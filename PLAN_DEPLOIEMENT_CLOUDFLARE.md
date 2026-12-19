# Plan de déploiement Cloudflare — QuestLearn AI V1 (préparation, aucun déploiement)

> **Aucun domaine n'est inventé dans ce plan.** Les noms ci-dessous sont des gabarits
> (`<DOMAINE>`, `<SOUS-DOMAINE>`) à remplacer par ceux que le propriétaire fournira.
> Aucune création DNS, aucun certificat, aucun déploiement n'a été effectué.

## 1. Principe

Cloudflare Pages héberge le frontend React statique. Laravel, le service RAG et MySQL restent sur un VPS ;
Cloudflare ne fournit pas l'exécution PHP/Python ni la base de données pour cette architecture.

```
Navigateur ──HTTPS──▶ Cloudflare Pages (frontend) ──HTTPS API──▶ VPS
                                                               ├─ Nginx + PHP-FPM (Laravel, document root=public/)
                                                               ├─ MySQL/MariaDB (privé, jamais exposé)
                                                               ├─ Stockage privé PDF
                                                               └─ RAG privé : FastAPI:8010 · vecteurs/embeddings
```

Le navigateur appelle l'API Laravel directement via `VITE_API_URL` (HTTPS). Le backend autorise uniquement
l'origine Pages déclarée dans `CORS_ALLOWED_ORIGINS`. Les identifiants MySQL et les secrets Workers AI/RAG
restent sur le VPS, jamais dans les variables `VITE_*`.

## 2. Option A — VPS dédié (recommandée pour cette architecture)

| Besoin | Dimensionnement indicatif (à chiffrer chez le fournisseur) |
|---|---|
| Laravel + MySQL + RAG | à dimensionner selon stockage PDF, embeddings et trafic ; frontend servi par Pages |
| + Ollama local (`llama3.2:3b` Q4 + `bge-m3`) | prévoir **8 Go RAM minimum, 16 Go confortables** + SSD rapide ; CPU sans GPU = réponses lentes |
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
| `<FRONTEND_DOMAIN>` | CNAME Pages fourni par Cloudflare | projet Pages | Activé |
| `api.<DOMAIN>` | A/AAAA ou CNAME fourni par l'hébergeur | VPS / Tunnel | **Activé** (orange) |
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
- Laravel : `APP_URL=https://api.<DOMAIN>`, `FRONTEND_URL=https://<FRONTEND_DOMAIN>`, `CORS_ALLOWED_ORIGINS=https://<FRONTEND_DOMAIN>`,
`trustProxies` limité aux plages CF, cookies sécurisés (`SESSION_SECURE_COOKIE=true`).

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
4. Configurer les variables Cloudflare Pages (`VITE_API_URL=https://api.<DOMAIN>/api`, `VITE_USE_MOCK_DATA=false`), commande `npm run build`, répertoire `frontend/dist`.
5. Déployer le frontend sur Pages, puis configurer DNS/CORS/certificat API + Full(strict) + règles WAF/cache ci-dessus.
6. Services IA : démarrer FastAPI/Ollama/Chroma en privé, tester le chatbot, sinon laisser le repli 503 propre.
7. Comptes initiaux (admin fort créé hors dépôt), tests E2E publics (parcours étudiant + admin),
   vérifications de la section sécurité (ports fermés, zéro secret exposé).
8. Sauvegarde initiale + test de restauration en isolé avant ouverture.

## 12. Configuration encore requise

- Domaine frontend, domaine API, fournisseur VPS et accès SSH.
- Hôte MySQL privé, nom de base et compte SQL à privilèges minimaux, transmis uniquement via le gestionnaire de secrets du VPS.
- SMTP opérationnel pour la réinitialisation de mot de passe.
- Variables `CF_ACCOUNT_ID` / `CF_API_TOKEN` pour Workers AI et secret RAG privé. Ne jamais les configurer dans Cloudflare Pages.
- Les fichiers `.env.production.example` et `frontend/.env.production.example` sont des modèles sans secrets. Le build Pages échoue volontairement si `VITE_API_URL` n'est pas une URL HTTPS valide.
- Aucune migration, connexion ou écriture n'a été exécutée sur une base de production ; effectuer sauvegarde et revue des migrations avant le premier `migrate --force`.
