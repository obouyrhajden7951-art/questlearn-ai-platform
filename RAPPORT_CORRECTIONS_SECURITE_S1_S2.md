# Rapport de corrections sécurité S1/S2 — QuestLearn AI

Date : 2026-12-11 · Périmètre : CORS, pdfparser, tokens/reset, rate limiting, en-têtes/proxies,
comptes démo, hygiène Git. **Aucune écriture sur la base principale `questlearn_ai`**
(tous les tests tournent sur SQLite mémoire via `RefreshDatabase` ; aucune migration exécutée sur MySQL).

## R1 — CORS wildcard + credentials

- **État initial** : `config/cors.php` = `allowed_origins: ['*']`, `supports_credentials: true`.
- **Correction** : origines lues depuis `CORS_ALLOWED_ORIGINS` (liste CSV) ; à défaut, origines Vite
  locales uniquement si `APP_ENV=local`, sinon **aucune** origine cross-origin ; `*` retiré de la liste
  dès que `CORS_SUPPORTS_CREDENTIALS=true` (jamais `*` + credentials) ; credentials désactivés par défaut
  (auth Bearer, pas de cookie). Valeurs par environnement documentées dans `.env.example` et
  `phpunit.xml` (origine de test explicite).
- **Fichiers** : `config/cors.php`, `phpunit.xml`, `.env.example`.
- **Tests** : préflight avec origine autorisée → `Access-Control-Allow-Origin` égal à l'origine ;
  origine inconnue → la valeur renvoyée n'est pas l'origine inconnue (le navigateur bloque).
- **Résultat** : PASS. **Résiduel** : définir la vraie origine en production/staging au déploiement.

## R2 — Advisory pdfparser (S2)

- **État initial** : `smalot/pdfparser v2.14.0`, advisory GHSA-2fjp-6r8q-fg35 (PKSA-ktsg-5w3y-mfc6, HIGH, DoS par récursion sur PDF malformé).
- **Correction** : `composer update smalot/pdfparser --with-all-dependencies` → **v2.15.0** (correctif officiel, compatible `^2.3` déjà déclaré). `composer.lock` mis à jour (seul paquet touché).
- **Tests** : `composer audit` → **0 advisory** ; suites RAG + ressources (46 tests) vertes ; upload PDF réel E2E déjà validé sur le parseur (extraction inchangée, API publique identique en 2.15).
- **Résultat** : PASS. Voir `PLAN_GESTION_DEPENDANCES_V1.md`.

## R3 — Tokens Sanctum : durée, révocation, cookie HttpOnly évalué

- **État initial** : expiration 7 jours (10080 min), token en localStorage côté SPA, logout révoquant le token courant.
- **Correction appliquée (non brutale)** : expiration par défaut réduite à **24 h** (`config/sanctum.php` défaut 1440,
  `.env.example`, `phpunit.xml`) — les tokens existants gardent leur échéance déjà stockée ; le frontend
  déconnecte proprement au 401 (intercepteur existant). Rotation à chaque login déjà en place (nouveau token émis).
- **Cookie HttpOnly évalué** : l'architecture actuelle est Bearer + SPA cross-origin en dev (5173→8080) ;
  passer en cookie `stateful` exigerait même domaine, `SANCTUM_STATEFUL_DOMAINS`, CSRF cookie et refonte des
  appels — **différé à la production** (même domaine derrière Cloudflare le rendra naturel). Le Bearer reste
  acceptable en V1 avec 24 h de durée + révocation au reset (ci-dessous), à documenter comme dette assumée.
- **Tests** : token expiré → 401 ; token révoqué (logout) → 401 à la réutilisation ; accès après déconnexion refusé.
- **Résultat** : PASS (durée/révocation). **Résiduel** : migration cookie HttpOnly à planifier au déploiement.

## R4 — Rate limiting (login, IA, upload, admin)

- **État initial** : seul login/register étaient limités (10/min).
- **Correction** : limiteurs nommés configurables par environnement, appliqués par utilisateur (IP en repli) —
  `ai-chat` (30/min, préfixe IA étudiant + alias `student`), `ai-admin` (10/min : agent IA + génération de défis),
  `upload` (10/min : création/remplacement de ressources). Login/register inchangés (10/min).
- **Fichiers** : `app/Providers/AppServiceProvider.php`, `routes/api.php`, `.env.example`.
- **Tests** : 31ᵉ appel chat dans la minute → **429** ; limiteurs enregistrés vérifiés par test.
- **Résultat** : PASS. **Résiduel** : calibrer les seuils réels en staging selon l'usage.

## R5 — En-têtes de sécurité + trustProxies

- **Correction** : middleware `SecurityHeaders` global — `nosniff`, `Referrer-Policy: no-referrer`,
  `X-Frame-Options: SAMEORIGIN`, `Permissions-Policy` minimale, CSP `default-src 'none'; frame-ancestors 'self'`
  (adaptée à une API JSON ; l'iframe vidéo externe, quand elle sera implémentée côté admin, exigera l'ajout
  explicite de ses domaines à `frame-src` côté page, pas côté API) ; HSTS **uniquement si la requête est HTTPS**.
  `trustProxies` activé uniquement si `TRUSTED_PROXIES` est défini (jamais `*` par défaut).
- **Tests** : en-têtes présents sur réponse API ; HSTS absent en HTTP.
- **Résultat** : PASS.

## R6 — Récupération de mot de passe (implémentée)

- **État initial** : aucun endpoint ; page frontend « simulation » sans effet.
- **Correction** : migration additive `password_reset_tokens` (000017, gardée par `hasTable`) ;
  `POST /auth/forgot-password` (réponse générique anti-énumération, throttle 5/min) et
  `POST /auth/reset-password` (token du broker, expiration 60 min du broker existant) qui réinitialise
  le mot de passe **et révoque tous les tokens Sanctum** de l'utilisateur.
  URL du lien = `FRONTEND_URL/reset-password?token=…&email=…` (configurable).
  Frontend : `ForgotPasswordPage` branchée sur l'API réelle (messages honnêtes, erreurs affichées),
  nouvelle page `ResetPasswordPage` (route publique `/reset-password`).
  Note schéma : la table `utilisateur` n'a pas de colonne `remember_token` — le reset ne la touche pas
  (la révocation Sanctum fait foi).
- **Tests** : flux complet (demande → notification → reset → ancien MDP refusé, nouveau accepté,
  ancien token révoqué), token invalide → 422, e-mail inconnu → même réponse générique.
- **Résultat** : PASS. **Résiduel** : l'envoi réel exige un SMTP configuré en production (`MAIL_*`) ;
  en dev, le lien part dans les logs/notifications selon le driver configuré.

## R7 — Comptes démo

- **État initial** : `ChatbotDemoSeeder` crée/réinitialise les comptes démo id 1/2 avec mots de passe publics du dépôt, sans garde.
- **Correction** : le seeder **refuse de s'exécuter en production** (sauf opt-in explicite `CHATBOT_DEMO_ALLOW_IN_PRODUCTION`).
  Nouvelle commande `php artisan questlearn:create-admin` : mot de passe via variable d'environnement ou saisie cachée,
  jamais en argument ni en dur ; refus des doublons ; minimum 12 caractères.
- **Tests** : seeder refusé en environnement production simulé ; commande admin créée depuis l'environnement, doublon refusé.
- **Résultat** : PASS (code). **Résiduel (procédure, hors code)** : en production, désactiver/rotater les comptes
  démo présents dans une base importée et créer les admins réels via la commande — **aucune suppression effectuée ici**
  (base principale intouchée, décision propriétaire requise).

## R8 — Hygiène Git (phase 7)

- **État initial** : dépôt sans commit, 57 entrées non suivies, log de 17,3 Mo non ignoré, dump SQL présent.
- **Correction** : `.gitignore` complété (logs `*.log`, dump SQL, `.phpunit.result.cache`, `frontend/dist`,
  `node_modules/`, sauvegardes `*.bak-v12*`, stockage privé). Vérifié par `git check-ignore` sur les 7 chemins sensibles.
  Inventaire complet des entrées et checklist pré-commit : `CHECKLIST_GIT_PREPUBLICATION.md`.
- **Aucun commit ni push effectué** (en attente d'autorisation). **Résultat** : PASS (préparation), commit = décision propriétaire.

## R9 — Sauvegardes

Non implémentées dans cette phase (aucune procédure automatisée dans le code) — **risque résiduel ouvert**,
à traiter avant déploiement (plan dédié ; voir `RAPPORT_PREPUBLICATION_V1_MAJ.md` §6 R11).

## Non-régression

Suite complète : **558/558 OK** (549 + 9 tests `SecurityV1Test`), build frontend OK,
`composer audit` 0 advisory, `npm audit` 0 vulnérabilité. Détail dans `MATRICE_TESTS_SECURITE_V1.md`.
