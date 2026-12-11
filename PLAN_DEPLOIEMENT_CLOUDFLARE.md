# Plan de déploiement Cloudflare — QuestLearn AI V1 (Phase 1 : préparation, aucun déploiement)

> **Aucun domaine n'est inventé dans ce plan.** Les noms ci-dessous sont des gabarits
> (`<DOMAINE>`, `<SOUS-DOMAINE>`) à remplacer par ceux que le propriétaire fournira.
> Aucune création DNS, aucun certificat, aucun déploiement n'a été effectué.

> **Mise à jour 2026-12-11 — limites d'upload dans la chaîne complète** :
> navigateur → Cloudflare (limite de taille du plan ; plan gratuit documenté à 100 Mo, à reconfirmer
> au plan retenu) → serveur web → PHP (`upload_max_filesize`/`post_max_size`) → Laravel (`max:20480` Ko).
> Le plafond le plus bas gagne. Configuration cible production : PHP `upload_max_filesize=20M`,
> `post_max_size=21M` ; nginx `client_max_body_size 21m` (Apache : `LimitRequestBody` ≥ 21 Mio) ;
> Laravel inchangé à 20 Mo. Mesuré en dev le 2026-12-11 : PHP CLI autonome 2 Mo/8 Mo (plafond effectif
> local — d'où les erreurs explicites ajoutées côté app), PHP XAMPP 40 Mo/40 Mo (plafond Laravel applicable).
> Les uploads PDF restent privés (disque `local`, téléchargement authentifié scopé) : aucun cache
> Cloudflare sur `/api/*` ni sur les fichiers (règles du §8 inchangées).

## 1. Principe

Cloudflare protège et expose le site ; il n'héberge ni Laravel ni MySQL. Il faut donc un **serveur d'origine**
(Option A) ou un hébergeur compatible (Option B), plus les services IA séparés si conservés.

```
Navigateur ──HTTPS──▶ Cloudflare (DNS + WAF + cache statique) ──HTTPS Full(strict)──▶ Origine
                                                                                      ├─ Nginx/Apache + PHP-FPM (Laravel)
                                                                                      ├─ MariaDB (privé, jamais exposé)
                                                                                      ├─ Stockage privé PDF (disque local)
                                                                                      └─ IA (privé) : FastAPI:8010 · Ollama:11434 · Chroma:8000
```

## 2. Option A — VPS dédié (recommandée pour cette architecture)

| Besoin | Dimensionnement indicatif (à chiffrer chez le fournisseur) |
|---|---|
| Laravel + MariaDB + frontend statique | 2 vCPU / 4 Go RAM suffisent pour un lancement V1 à trafic modéré |
| + Ollama local (`llama3.2:3b` Q4 + `bge-m3`) | prévoir **8 Go RAM minimum, 16 Go confortables** + SSD rapide (modèles ~2–3 Go, KV-cache en RAM) ; CPU sans GPU = réponses lentes |
| Alternative IA sans LLM local | le code supporte déjà des fournisseurs externes (`llm_provider=xai` côté RAG ; agent admin via Cloudflare Workers AI) → VPS 2 vCPU/4 Go + coûts d'API au volume, à comparer |

- **Avantages** : contrôle complet (Docker possible, FastAPI/Ollama/Chroma sur le même hôte en réseau privé,
  tâches planifiées, queues, sauvegardes locales).
- **Inconvénients** : maintenance serveur à la charge du propriétaire (mises à jour, pare-feu, supervision).
- **Origine verrouillée** : pare-feu n'ouvrant que 443 aux plages Cloudflare (ou Tunnel, §5) ;
  80 seulement pour la redirection HTTPS ; 3306/8000/8010/11434 **jamais ouverts publiquement**.
- **TLS origine** : certificat Cloudflare Origin CA (15 ans, gratuit) ou Let's Encrypt ;
  mode **Full (strict)** obligatoire dans les deux cas.

## 3. Option B — Hébergement mutualisé (évaluation)

| Critère | Exigence QuestLearn | Mutualisé typique |
|---|---|---|
| PHP ≥ 8.3 + Laravel 13 | requis | souvent disponible (à vérifier/extensions requises) |
| Composer + SSH | déploiement reproductible | variable selon l'offre |
| Document root = `public/` | requis (sinon l'app est exposée) | paramétrable sur certains hébergeurs |
| Stockage privé hors webroot | requis (PDF) | possible si disque non public accessible |
| Cron + queues | cron oui ; queues = worker dédié | cron souvent oui, worker rarement |
| FastAPI / Docker / Ollama / Chroma | requis pour le RAG local | **généralement incompatibles** |

**Conclusion** : un mutualisé peut héberger Laravel + MariaDB + le frontend **sans le RAG local**
(soit IA externe via les fournisseurs déjà supportés par le code, soit chatbot désactivé proprement en 503),
mais ne peut pas être assumé compatible avec Docker/Ollama/Chroma. À retenir seulement si l'IA locale est abandonnée pour la V1 publique.

## 4. DNS & enregistrements (à compléter par le propriétaire)

| Nom | Type | Cible | Proxy |
|---|---|---|---|
| `<DOMAINE>` (apex) | A/AAAA ou CNAME selon l'hébergeur | IP origine ou cible Tunnel | **Activé** (orange) |
| `api.<DOMAINE>` (optionnel) | CNAME | même origine | Activé — utile si l'API doit avoir ses propres règles WAF/cache |
| `admin.<DOMAINE>` (optionnel, **non recommandé en V1** : l'admin est déjà protégé par rôle côté app ; un sous-domaine séparé n'ajoute de valeur qu'avec Access Policy, hors périmètre) | — | — | — |

Règles : aucun enregistrement ne doit pointer directement les ports internes ; DNS-only (gris) interdit pour
l'apex et l'API en production (exposition de l'IP origine).

## 5. Cloudflare Tunnel (option à évaluer)

- **Principe** : `cloudflared` sur l'origine crée un tunnel sortant ; aucun port entrant à ouvrir.
- **Pour** : surface d'exposition minimale (pas d'IP origine publique), TLS edge inclus, Access possible pour une future admin renforcée.
- **Contre** : dépendance au démon, WebSocket/limites du plan à vérifier pour le streaming IA, debugging plus indirect.
- **Décision proposée** : démarrer en **proxy classique + pare-feu restreint aux plages CF** (simple, réversible),
  Tunnel en option si l'hébergeur l'impose ou si l'origine est derrière un NAT. Ne pas activer de tunnel sur la machine de développement comme « production ».

## 6. SSL/TLS et redirections

- Mode **Full (strict)** ; « Always Use HTTPS » activé ; HSTS chez Cloudflare (après validation HTTPS complet).
- Certificat origine : Origin CA CF ou Let's Encrypt avec renouvellement automatique documenté.
- Laravel : `APP_URL=https://<DOMAINE>`, `trustProxies` plages CF (plan sécurité S5), cookies sécurisés (`SESSION_SECURE_COOKIE=true`).

## 7. WAF, rate limiting, bots (règles à créer après mise en ligne, plan gratuit inclus)

- Laisser le **OWASP/managed ruleset** actif par défaut.
- Règles de rate limiting dédiées (en complément du throttle applicatif) :
  `POST /api/auth/login` et `/register` (déjà 10/min applicatif), `POST /api/etudiant/ai/*` (coût LLM),
  uploads `POST /api/admin/lecons/*/ressources`.
- Ne pas créer de règle « skip » globale sur `/api/*` ; bypass cache uniquement sur les uploads (voir §8).
- Bot Fight Mode : activable si le trafic le justifie (sans casser les clients API mobiles/tiers — à tester).

## 8. Cache (règles impératives)

| Chemin | Règle |
|---|---|
| `/api/*` | **Bypass cache** (réponses privées par token) ; `Cache-Control: private, no-store` côté app si absent |
| PDF/documents (`/api/*/ressources/*/fichier`) | **Bypass total**, jamais de cache public |
| Assets Vite (`/assets/*` hashés) | Cache long (1 an) + `immutable` |
| `index.html` SPA | Cache court ou bypass (toujours la dernière version déployée) |

## 9. Durcissement origine (checklist déploiement)

- Pare-feu : 443 depuis les plages CF uniquement ; SSH par clé + fail2ban/iptables équivalent ; 3306/8000/8010/11434 fermés.
- `.env` hors webroot, permissions 600 ; `storage/` et `bootstrap/cache/` inscriptibles par PHP uniquement ;
  document root = `public/` ; interdire l'accès web à `storage/`, `vendor/`, `.git/`.
- `APP_DEBUG=false` (gate), logs en `warning`, rotation des logs, pas de `storage/logs` dans le dépôt (plan sécurité F-G1).
- Processus : `php artisan optimize` (config/route/view cache) — à vérifier avec les routes dynamiques de l'app (tests en staging).

## 10. Coûts (ordres de grandeur à confirmer chez les fournisseurs — aucun engagement)

- Domaine : ~10–20 €/an. Cloudflare : plan gratuit suffisant pour DNS/proxy/règles de base ; plans supérieurs selon WAF avancé.
- VPS 2 vCPU/4 Go : typiquement 5–15 €/mois ; 4 vCPU/8–16 Go (avec Ollama local) : typiquement 15–45 €/mois.
- IA externe (si retenue) : coût au volume (tokens/embeddings), à estimer sur le trafic réel du chatbot — le code supporte déjà xAI (RAG) et Cloudflare Workers AI (agent admin).
- Sauvegardes externes chiffrées : quelques €/mois selon volume (procédure dédiée).

## 11. Séquence de déploiement (après autorisation explicite uniquement)

1. Choisir domaine + hébergeur (Option A recommandée) → créer l'origine, installer la stack.
2. Déployer le code (branche release), `composer install --no-dev`, config prod (gates du plan sécurité).
3. Base neuve : migrations **relues** puis exécutées sur la base de production vierge
   (jamais de copie de la base locale sans décision explicite du propriétaire).
4. Build frontend (`VITE_API_URL=https://<DOMAINE>/api`, `VITE_USE_MOCK_DATA=false`), upload des assets.
5. DNS Cloudflare + certificat origine + Full(strict) + règles WAF/cache ci-dessus.
6. Services IA : démarrer FastAPI/Ollama/Chroma en privé, tester le chatbot, sinon laisser le repli 503 propre.
7. Comptes initiaux (admin fort créé hors dépôt), tests E2E publics (parcours étudiant + admin),
   vérifications de la section sécurité (ports fermés, zéro secret exposé).
8. Sauvegarde initiale + test de restauration en isolé avant ouverture.
