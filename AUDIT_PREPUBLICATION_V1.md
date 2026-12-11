# Audit pré-publication V1 — QuestLearn AI (Phase 1, lecture seule)

Date : 2026-12-10 · Aucun code, aucune configuration et aucune base modifiés pendant cet audit.
Vérifications : lecture du code/config, `composer audit`, `npm audit`, comptages DB en lecture seule,
scan du bundle construit. La base principale `questlearn_ai` n'a reçu **aucune écriture** (SELECT uniquement).

État de référence confirmé : suite PHPUnit 548/548, build frontend OK, parcours étudiant V1 validé en E2E isolé.

> **Mise à jour 2026-12-11** (voir `RAPPORT_PREPUBLICATION_V1_MAJ.md`) : suite portée à **549/549**
> (+1 test filtre groupe) ; upload PDF réel vérifié en E2E isolé et erreurs d'upload
> rendues explicites (message PHP `upload_max_filesize` dans le formulaire) ; création de
> chapitre et de groupe vérifiées en UI ; vues admin étudiants/groupes branchées sur l'API réelle.
> **Constats initiaux toujours ouverts** : CORS wildcard (F-B1), advisory pdfparser (F-B2, revérifié présent),
> token localStorage (F-F1), throttles IA/upload (F-B3), hygiène Git/logs (F-G1, dépôt toujours sans commit),
> pas de reset de mot de passe (F-B4), pas d'en-têtes de sécurité (F-B5), pas de trustProxies (F-B6).
> Limite effective d'upload mesurée : PHP CLI autonome 2 Mo < Laravel 20 Mo (incohérence locale gérée par
> message explicite) ; PHP XAMPP 40 Mo ⇒ plafond Laravel 20 Mo atteint (cohérent).

## Synthèse des sévérités

| Sévérité | Nombre | Détail |
|---|---|---|
| CRITIQUE | 0 exploitable confirmé | Aucune faille d'autorisation/IDOR démontrée (couverte par les 548 tests de rôles/scopes) |
| ÉLEVÉ | 6 | CORS wildcard, pdfparser (CVE DoS), token localStorage longue durée, absence de throttle IA/upload, hygiène Git/logs, configuration dev active (APP_DEBUG) |
| MOYEN | 7 | Pas de récupération de mot de passe, pas d'en-têtes de sécurité, pas de TrustProxies, pas de rotation des tokens, secrets démo en dur dans le seeder, session/token 7 jours, RAG manuel sans supervision |
| FAIBLE | 6 | `AI_PROVIDER` en double dans `.env`, bundle 1,5 Mo mono-chunk, `LOG_LEVEL=debug`, dump SQL dans le dépôt, pas de politique de rétention des logs, pas de CSP |

## Backend

### F-B1 — CORS wildcard avec credentials — ÉLEVÉ
- **Où** : `config/cors.php` (`allowed_origins: ['*']`, `supports_credentials: true`, `paths: api/*`).
- **Risque** : toute origine web peut appeler l'API ; combiné à un token volé (voir F-F1), il facilite l'exfiltration. En production, le wildcard + credentials est aussi rejeté par les navigateurs modernes (fonctionnement incohérent).
- **Correction** : restreindre `allowed_origins` au(x) domaine(s) frontend de production via variable d'environnement ; `supports_credentials` à `false` tant que l'auth est en Bearer (pas de cookie).
- **Vérification** : test Feature vérifiant l'en-tête `Access-Control-Allow-Origin` pour une origine autorisée (200) et une origine inconnue (pas d'en-tête CORS), + test navigateur cross-origin.

### F-B2 — Dépendance `smalot/pdfparser` vulnérable (DoS) — ÉLEVÉ
- **Où** : `composer.lock` (≤ 2.14.0), advisory **GHSA-2fjp-6r8q-fg35 / PKSA-ktsg-5w3y-mfc6** — récursion infinie sur PDF malformé (`Form::getText()`).
- **Risque** : un PDF piégé importé dans un cours peut bloquer le processus d'extraction/indexation RAG (le parseur est utilisé par `RagResourceTextExtractor`).
- **Correction** : `composer update smalot/pdfparser` (version corrigée), extraction bornée (timeout/try-catch déjà partiellement présents côté service RAG à confirmer en Phase 2).
- **Vérification** : `composer audit` à 0 + tests `RagCourseIndexingTest`/`AdminRessourceTest` verts + rejeu d'un PDF piégé en base isolée.

### F-B3 — Throttle limité à login/register — ÉLEVÉ
- **Où** : `routes/api.php:61-62` (`throttle:10,1` login/register uniquement). Chatbot, compagnon IA,
  agent admin, génération de défis IA et uploads n'ont **aucune limitation**.
- **Risque** : abus coûteux (appels LLM), épuisement des ressources, contournement indirect des quotas amont.
- **Correction** : rate limiting par route (`throttle` nommé par utilisateur) sur IA/upload/agent ; constantes dans `RouteServiceProvider`/bootstrap ; 429 JSON propre.
- **Vérification** : test Feature (N+1ᵉ requête → 429) sur chat et upload.

### F-B4 — Pas de récupération de mot de passe — MOYEN
- **Où** : aucune route `forgot/reset` backend ; `ForgotPasswordPage.tsx` affiche « Simulation de Récupération (Mode Démo) ».
- **Risque** : fonctionnalité morte en production + comptes perdus irrécupérables.
- **Correction (choix à valider)** : implémenter reset par token éphémère (nouvelle table `password_reset_tokens`, e-mail ou code admin) **ou** retirer la page du build de production.
- **Vérification** : tests du flux complet (demande → reset → ancien MDP refusé, nouveau accepté).

### F-B5 — Pas d'en-têtes de sécurité HTTP — MOYEN
- **Où** : aucun middleware d'en-têtes (`bootstrap/app.php` : seuls `role`/`active` aliasés).
- **Risque** : sniffing MIME, clickjacking de l'aperçu PDF, fuite de referrer.
- **Correction** : middleware ajoutant `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`,
  `X-Frame-Options: SAMEORIGIN` (ou CSP `frame-ancestors 'self'`), `Permissions-Policy` minimale ; HSTS côté Cloudflare/origine HTTPS.
- **Vérification** : test Feature sur les en-têtes d'une réponse API + d'un téléchargement PDF.

### F-B6 — Proxies de confiance non configurés — MOYEN
- **Où** : aucun `trustProxies` dans `bootstrap/app.php`/`config`.
- **Risque** : derrière Cloudflare, l'IP réelle du client et le schéma HTTPS sont faux → rate limiting et logs par IP faussés, URLs générées en http.
- **Correction** : `trustProxies(at: [...plages Cloudflare...])` (ou `*` restreint aux IPs CF documentées) uniquement en production.
- **Vérification** : test avec `X-Forwarded-For/Proto` simulés + contrôle visuel des URLs générées.

### F-B7 — Tokens Sanctum : durée longue et accumulation — MOYEN
- **Où** : `SANCTUM_EXPIRATION=10080` (7 jours) ; base principale : 50 tokens pour 3 utilisateurs.
- **Risque** : fenêtre d'exploitation longue en cas de vol (voir F-F1) ; bruit en base.
- **Correction** : expiration réduite en production (ex. 24 h), purge des tokens expirés (commande planifiée), révocation à la déconnexion déjà effective.
- **Vérification** : test d'expiration (token ancien refusé) + commande de purge testée sur base isolée.

### Points conformes vérifiés (backend)
- Autorisation par rôle + compte actif sur toutes les routes (`EnsureRole`/`EnsureAccountIsActive`, 403/401 JSON propres) ; scopes métier par groupe/cours testés (IDOR couverts par la suite).
- `fillable` explicites sur les modèles (pas de mass-assignment sauvage) ; requêtes paramétrées (les seuls `DB::statement` sont des DDL de migrations à constantes fixes).
- Uploads : MIME réel (`mimes`), taille configurable (`RESSOURCE_MAX_FILE_SIZE_KB`, défaut 20 Mo), noms hachés, disque **privé**, téléchargement authentifié et scopé. `AUTRE` (zip/docx…) sans restriction de type détecté par extension : à durcir si des types sensibles sont acceptés en production.
- Exceptions API rendues en JSON propre (401 géré) ; `APP_DEBUG` local uniquement — **gate de publication** : `APP_ENV=production`, `APP_DEBUG=false` (voir plan).
- Health check `/up` présent.

## Frontend

### F-F1 — Token Sanctum en `localStorage` (par défaut « se souvenir ») — ÉLEVÉ
- **Où** : `frontend/src/services/storage.service.ts` (`localStorage` si rememberMe, défaut `true`), durée 7 jours.
- **Risque** : tout XSS = vol de session longue durée. Mitigations actuelles : aucun `dangerouslySetInnerHTML` (0 occurrence), React échappe par défaut.
- **Correction** : défaut sessionStorage (onglet) plutôt que local, durée de vie courte côté serveur (F-B7), CSP stricte en production (Phase 3), rotation après login déjà effective (nouveau token à chaque connexion).
- **Vérification** : test navigateur (token absent du localStorage par défaut) + revue CSP.

### F-F2 — Bundle monolithique 1,5 Mo — FAIBLE (performance)
- **Où** : `frontend/dist/assets/index-*.js` ≈ 1 530 Ko, 1 chunk, aucun sourcemap publié (conforme).
- **Correction** : `code-splitting` par route (`React.lazy`) en Phase 3 si le temps le permet ; en attendant, chargement accepté mais signalé.
- **Vérification** : taille du build + Lighthouse en staging.

### Points conformes vérifiés (frontend)
- Aucun secret dans le bundle (scan `AI_API_KEY`, `CLOUDFLARE_API_TOKEN`, clés `sk-…` : faux positif unique sur une classe CSS `mask-image`) ; `VITE_*` ne contient que l'URL API et le flag mock.
- `npm audit` : **0 vulnérabilité**.
- Routes protégées par rôles (`AuthGuard`/`RoleGuard`), déconnexion réelle (révocation serveur), erreurs API affichées sans stack technique côté étudiant (les fallbacks mock ont été conditionnés lors de la V1 étudiant).
- **Reste** : pages admin encore mockées/codées en dur (voir audit admin précédent) — bloquant pour déclarer l'admin « prêt », traité dans le plan admin, pas un problème de sécurité ROI.

### F-F3 — Pas de CSP — MOYEN
- Aucune `Content-Security-Policy` (ni meta ni en-tête). Nécessaire surtout pour l'iframe vidéo externe (Phase 5 admin non encore implémentée) et la protection XSS en profondeur.
- **Correction** : CSP par en-têtes serveur (PascalCase) : `default-src 'self'`, `frame-src` limité aux domaines vidéo autorisés, `object-src 'none'`, `base-uri 'self'`.
- **Vérification** : console navigateur sans violation sur les pages V1 + test d'en-tête.

## Services IA / RAG

### F-I1 — Aucun packaging Docker dans le dépôt — MOYEN (déploiement)
- **Où** : aucun `Dockerfile`/`docker-compose.yml` trouvé (profondeur 3). Ollama (11434), Chroma (8000) et FastAPI (8010) sont des services **externes non décrits** dans le repo.
- **Risque** : impossible de reproduire l'environnement de production à l'identique ; dérive de configuration.
- **Correction** : figer les versions/modèles (déjà dans `config.py` : llama3.2:3b, bge-m3 ✓) et documenter/scriptér le démarrage (compose privé d'infra, hors dépôt applicatif si besoin).
- **Vérification** : déploiement staging rejoué depuis la documentation seule.

### F-I2 — Surface d'exposition des services internes — MOYEN (à verrouiller au déploiement)
- FastAPI : token Bearer **obligatoire et fail-closed** (`hmac.compare_digest`, rejet si token configuré vide), docs/OpenAPI désactivées, aucune CORS → conforme pour un usage serveur-à-serveur.
- Ollama/Chroma : adresses par défaut `127.0.0.1` côté app ✓ mais **rien ne garantit** leur bind au démarrage (hors repo, voir F-I1).
- **Correction déploiement** : bind `127.0.0.1`/réseau privé uniquement, jamais publiés ; accès uniquement depuis Laravel (même hôte/VPC) ; pare-feu.
- **Vérification** : scans de ports depuis l'extérieur en staging (les ports 8000/8010/11434 doivent être injoignablespubliquement).

### F-I3 — Comportement en cas d'indisponibilité IA — FAIBLE (déjà géré)
- Le chatbot répond 503 propre sans enregistrer de faux message (testé) ; l'indexation RAG collecte les erreurs par cours sans corrompre l'existant. Reste : aucune supervision/alerting sur les échecs d'indexation récurrents.

## Base de données (lecture seule)

- 49 tables, intégrité par migrations additives gardées (`hasTable`/`hasColumn`) — rejouables sur base vierge (prouvé en SQLite).
- Comptes principaux : 2 admins actifs, 1 étudiant démo, 50 tokens Sanctum (voir F-B7).
- **Comptes démo à désactiver/rotation avant production** : mots de passe présents dans le seed du dépôt
  (`Admin12345!` / `Etudiant123!`, `ChatbotDemoSeeder`) — MOYEN : création de comptes prod distincts, désactivation des démos.
- Hashage des mots de passe : cast `hashed` (bcrypt) ✓. Aucun hash dans le dump SQL du dépôt (0 occurrence `$2y$`) ✓.
- Sauvegarde : aucune procédure planifiée dans le code (`routes/console.php` vide) — voir `PLAN_BACKUP_RESTAURATION_V1.md` (mission phases suivantes).

## Dépôt & hygiène

### F-G1 — Dépôt sans aucun commit, artefacts non ignorés — ÉLEVÉ
- Branche `virsion2` **sans commit** : tout est non suivi. `.env` est bien ignoré (`/.env`) ainsi que `rag_service/.env`,
  mais **`storage/logs/laravel.log` (16,8 Mo) n'est pas ignoré**, ni le dump `questlearn_ai_final_v3.sql`,
  ni `.phpunit.result.cache`. Un premier commit sans triersionnerait logs et dump métier.
- **Correction** : compléter `.gitignore` (logs, dump SQL, caches) **avant** le premier commit ; revérifier `git status` ; commiter ensuite (jamais de `.env`).
- **Vérification** : `git status --ignored` + `git ls-files` ne contenant aucun secret/log/dump.

### F-G2 — Hygiène de configuration locale — FAIBLE
- `AI_PROVIDER` présent **2 fois** dans `.env` ; `LOG_LEVEL=debug` ; `APP_DEBUG=true`, `APP_ENV=local` (normal en dev, **gates** de publication).
- Bundle sans sourcemaps ✓ ; pas de secrets dans le frontend ✓ (voir ci-dessus).

## Dépendances

- **`composer audit` : 1 advisory HIGH** (`smalot/pdfparser`, F-B2). Reste : à jour (Laravel 13.46, Sanctum 4).
- **`npm audit` : 0 vulnérabilité.**
