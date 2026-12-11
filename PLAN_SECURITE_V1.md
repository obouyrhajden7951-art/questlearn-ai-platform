# Plan de sécurité V1 — QuestLearn AI

Phase 2/3 de la mission publication. **Aucune correction appliquée tant que l'audit n'est pas validé.**
Chaque item : correction proposée → test de vérification. Base de test isolée uniquement pendant les tests.

> **Mise à jour 2026-12-11** : fait depuis l'audit initial — messages d'erreur d'upload explicites
> (erreurs PHP `upload_max_filesize` traduites dans `Store/UpdateRessourceRequest`, affichées dans le
> formulaire), upload PDF réel validé E2E. **Toujours ouvert** : S1 CORS, S2 pdfparser (advisory revérifié
> présent le 2026-12-11), S3 throttles IA/upload, S4 en-têtes, S5 trustProxies, S6 expiration/purge des tokens,
> S7 récupération de mot de passe (décision en attente), S8 durcissement AUTRE.
> **Alignement des limites d'upload (nouveau, lié à S3/S8)** : plafond effectif = min(PHP ini, Laravel 20 Mo,
> serveur web, Cloudflare). Valeurs mesurées : PHP CLI autonome 2 Mo/8 Mo (dev actuel, incohérent avec les
> 20 Mo annoncés — traité par message explicite, pas par augmentation silencieuse) ; PHP XAMPP 40 Mo/40 Mo
> (cohérent, le plafond Laravel s'applique). En production : fixer `upload_max_filesize=20M`,
> `post_max_size=21M` (≥ plafond Laravel + marge multipart), `client_max_body_size ≥ 21m` (nginx) ou
> `LimitRequestBody` (Apache), et vérifier la limite du plan Cloudflare retenu (plan gratuit documenté à
> 100 Mo — supérieure au plafond Laravel, donc non bloquante). Ne pas relever au-delà de 20 Mo sans analyse
> de charge/malveillance (les uploads alimentent l'extraction RAG).

## Gates de publication (bloquantes, pas des vulnérabilités en dev)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domaine réel>` (à fournir par le propriétaire).
- [ ] CORS restreint au domaine frontend (F-B1).
- [ ] Comptes démo désactivés ou mots de passe tournés ; comptes prod créés hors dépôt (F-G1/moyen §DB).
- [ ] `composer audit` à 0 advisory (F-B2).
- [ ] `.gitignore` complété **avant** premier commit (F-G1) ; `git ls-files` audité.

## Phase 2 — Backend (ordre proposé)

| # | Correction | Fichiers touchés (prévus) | Test de vérification |
|---|---|---|---|
| S1 | CORS : origines via env (`CORS_ALLOWED_ORIGINS`), `supports_credentials=false` en Bearer | `config/cors.php`, `.env.example` | Test CORS origine autorisée/refusée ; E2E navigateur cross-origin |
| S2 | `composer update smalot/pdfparser` (+ tout advisory futur) | `composer.lock` | `composer audit` = 0 ; suite RAG + ressources verte ; PDF piégé en base isolée |
| S3 | Rate limiting IA/upload/agent : `throttle` par utilisateur sur chat, companion, agent, génération de défis, upload (valeurs à calibrer : ex. chat 30/min, upload 20/min) | `bootstrap/app.php` (limiteurs) ou routes | Tests 429 sur chaque famille |
| S4 | En-têtes de sécurité (middleware dédié) : nosniff, Referrer-Policy, frame-ancestors/CSP minimale pour l'API + aperçu PDF | nouveau middleware + `bootstrap/app.php` | Tests d'en-têtes API et téléchargement |
| S5 | `trustProxies` Cloudflare (plages officielles, via env/docs) | `bootstrap/app.php` | Test `X-Forwarded-*` (IP réelle dans logs/throttle, URLs https) |
| S6 | Tokens : `SANCTUM_EXPIRATION` réduit en prod (24 h recommandé), commande planifiée de purge des tokens expirés | `.env.example`, `routes/console.php` (schedule), commande dédiée | Test d'expiration ; purge sur base isolée |
| S7 | Récupération de mot de passe : **décision requise** — (a) implémenter (table `password_reset_tokens`, token 1 h, e-mail) ou (b) retirer la page démo du build prod | migration additive (a) ou page (b) | Tests du flux complet ou absence de la route en build prod |
| S8 | Durcir `AUTRE` uploads : MIME détecté restreint à une allowlist stricte (pas d'exécutables) | `StoreRessourceRequest`/config | Tests d'upload de fichiers interdits (422) |
| S9 | `.env` : supprimer le doublon `AI_PROVIDER`, `LOG_LEVEL=warning` en prod, documenter chaque variable requise | `.env.example` | Revue config staging |

## Phase 3 — Frontend

| # | Correction | Fichiers touchés (prévus) | Test |
|---|---|---|---|
| F1 | Token : défaut sessionStorage (ne plus écrire en localStorage sauf choix explicite « se souvenir » décoché par défaut) ; durée serveur réduite (S6) | `storage.service.ts`, `LoginForm`/auth store | Test navigateur : localStorage vide par défaut ; XSS simulé ne récupère rien en session |
| F2 | CSP applicative (meta ou en-têtes serveur au choix de la Phase 2/S4) adaptée aux iframes vidéo autorisées (admin Phase 5) | en-têtes serveur (S4) | Console navigateur sans violation sur parcours V1 |
| F3 | Aucun nouveau secret dans le bundle (garde-fou CI : grep du build) | script CI/build | Scan du `dist` à chaque build (0 secret) |
| F4 | Code-splitting par route (lazy) pour réduire le chunk initial | `AppRoutes.tsx` | Taille du chunk initial + Lighthouse staging |
| F5 | Pages admin encore mockées : traitées par le plan admin (ne pas déclarer « prêt » tant qu'elles ne sont pas branchées) | (plan admin) | E2E admin |

## Services IA (déploiement, pas de code applicatif majeur)

- Bind privé uniquement pour FastAPI (8010), Ollama (11434), Chroma (8000) ; token RAG fort et **non vide**
  (le service refuse déjà de répondre sans token configuré — vérifier au démarrage staging).
- Figer les versions : FastAPI deps (`requirements.txt` déjà présent), modèles `llama3.2:3b` + `bge-m3`, collection Chroma `questlearn_course_documents`.
- Stratégie de repli déjà en place : chatbot 503 propre si RAG down ; indexation avec erreurs collectées (pas de corruption).
  Ajout recommandé : supervision (healthcheck `/v1/health` + alerte si down > seuil) — documenté dans le plan Cloudflare/déploiement, pas de code V1 obligatoire.

## Tests sécurité ciblés à ajouter (Phase 2, base isolée)

1. CORS (S1), en-têtes (S4), throttle IA/upload (S3), expiration token (S6), upload interdit (S8),
   reset MDP ou absence de page (S7), IP réelle derrière proxy (S5).
2. Non-régression : suite complète (548 tests à ce jour) + build à chaque lot.

## Hors périmètre V1

Sauvegarde/restauration automatisée (plan dédié), WAF managé fin (Cloudflare), authentification sociale/SSO,
chiffrement applicatif supplémentaire des PDF (le disque privé + téléchargement authentifié suffisent en V1).
