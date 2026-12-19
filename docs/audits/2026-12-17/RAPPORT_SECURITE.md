# Rapport de sécurité — QuestLearn AI

**Date :** 17 décembre 2026  
**Périmètre :** API Laravel, authentification/autorisation, stockage de fichiers, service RAG FastAPI, configuration, frontend React, intégration Supabase (état en lecture seule).  
**Méthode :** revue statique du code et des routes + exploitation des tests de sécurité exécutés (`SecurityV1Test`, `StudentAccessSecurityTest`, `RoleAccessTest`, `EtudiantEspaceTest`, tests de ressources/positionnement/examens/gamification) + scénario isolé. **Aucun test intrusif/destructif**, aucune écriture sur MySQL principal ou Supabase hébergé, aucun secret affiché.

---

## 1. Synthèse exécutive

| Domaine | Niveau global | Commentaire |
|---|---|---|
| Authentification & session | **Bon** | Sanctum, rôles, compte actif, expiration/révocation, CORS allowlist, en-têtes de sécurité, rate limit auth. |
| Autorisation & isolation des données | **Bon sur le flux étudiant** | Contrôles de propriété/groupe/cours testés sur tentatives, positionnement, examens, gamification, RAG. Quelques contrats admin/notifications et FormRequests restent fragiles. |
| Stockage & uploads | **Moyen** | Stockage privé, chemins contrôlés, téléchargement via contrôleur ; **SVG encore autorisé** pour les ressources ; image de couverture non branchée. |
| IA / RAG | **Moyen** | Jeton service RAG fail-closed, revalidation des sources côté Laravel ; mais 5 routes IA sans throttle admin, Chroma sans auth, règle anti-solution du compagnon seulement dans le prompt, config IA incohérente. |
| Base de données & triggers | **À risque** | Incohérence service ↔ triggers MySQL `conversation_ia` (compagnon/chatbot) non couverte par SQLite. |
| Frontend & données | **Faible pour un pilote** | Mocks/fake data persistants, fallback mock silencieux en analyse IA, pages admin factices, build production bloqué par HTTP/localhost. |
| Intégration Supabase | **En attente** | Aucune écriture hébergée ; bucket privé préexistant ; configuration et migration en attente d'accord explicite. |

**Verdict :** les fondations de sécurité backend sont sérieuses et testées, mais la plateforme n'est pas prête pour une exposition réelle sans corriger les points P0/P1 ci-dessous : incohérence triggers, throttling IA/tentatives, SVG, nettoyage des mocks frontend, gouvernance des secrets/OAuth, et validation réelle MySQL/navigateur.

---

## 2. Contrôles de sécurité confirmés

### 2.1 Authentification et session

- **Laravel Sanctum** : routes protégées par `auth:sanctum` + middleware `active` + `role:ADMIN`/`role:ETUDIANT`.
- **Compte inactif** : `EnsureAccountIsActive` renvoie 403 ; testé (`EtudiantEspaceTest`, `SecurityV1Test`).
- **Rôles** : `EnsureRole` vérifie strictement le rôle ; inscription étudiante force `ETUDIANT` et ignore une tentative de rôle ADMIN (`RegisterTest`).
- **Expiration / révocation** : `SANCTUM_EXPIRATION` configuré ; jeton expiré rejeté, jeton révoqué après logout rejeté (`SecurityV1Test`).
- **Reset mot de passe** : `Password::sendResetLink` / `Password::reset`, lien frontend configuré, tokens révoqués après réinitialisation (`SecurityV1Test`).
- **Réponses d'erreur auth génériques** : message identique pour email inexistant/mot de passe invalide (anti-énumération, testé `LoginTest`).
- **Rate limiting auth** : `register` et `login` 10/min, `forgot-password` et `reset-password` 5/min (`routes/api.php`).

### 2.2 En-têtes, CORS et transport

- `SecurityHeaders` ajoute `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `X-Frame-Options: SAMEORIGIN`, `Permissions-Policy`, CSP restrictive (`default-src 'none'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'`), `Cache-Control: private, no-store` sur `/api/*`, HSTS uniquement en HTTPS.
- CORS : origines limitées par `CORS_ALLOWED_ORIGINS` (défaut localhost/127.0.0.1:5173), méthodes/headers contrôlés, `supports_credentials: false` ; test `SecurityV1Test::test_cors_allows_configured_origin_and_rejects_unknown_origin`.
- Build production Vite refuse une `VITE_API_URL` non HTTPS/localhost, ce qui empêche un déploiement accidentel en HTTP.

### 2.3 Autorisation et isolation des données

Contrôles vérifiés par tests verts :
- **Tentatives** : propriétaire, défi validé, salle autorisée du parcours actif, option appartenant à la question, numéro d'essai/points/score/statut calculés serveur ; champs score/étoiles/XP non acceptés depuis le client (`StoreReponseRequest` limité) ; bonnes réponses jamais sérialisées (`EtudiantDefiResource`).
- **Positionnement** : test du groupe actif uniquement, questions/options étrangères rejetées, résultat privé, anti-doublon, rollback transactionnel.
- **Examens** : accès groupe/cours, questions/options étrangères et doublons rejetés, note masquée avant publication, copie d'un autre étudiant inaccessible.
- **Gamification** : données dérivées de l'utilisateur connecté, aucun endpoint d'attribution libre, accès admin aux données d'un étudiant réservé au rôle ADMIN.
- **RAG/chatbot** : `verifyCourseAccess`, sources revalidées fail-closed côté Laravel, conversation filtrée par propriétaire et type (`StudentAccessSecurityTest`, `ChatbotRagIntegrationTest`).
- **Groupes/cours inactifs ou incohérents** : un groupe inactif ou un mismatch cours/parcours ne donne pas accès au cours ou au jeu (`StudentAccessSecurityTest`).

### 2.4 Fichiers et stockage

- Stockage privé (`storage_path('app/private')`), chemins relatifs générés serveur, téléchargement via contrôleur avec contrôle d'accès ; noms de fichiers nettoyés (tests `RessourceStorageTest`, `AdminCoursImageCouvertureTest` attendus).
- Suppression avec vérification de partage de fichier (`AdminRessourceTest`) ; ressource analysée non supprimable.
- Bucket Supabase `cours-pdf` privé (vérifié en lecture seule) ; clé secrète réservée au serveur, clé publishable côté frontend ; `.env` ignoré par Git.

### 2.5 Service RAG

- Tous les endpoints exigent `Authorization: Bearer <RAG_API_TOKEN>` ; `require_service_token` compare en temps constant (`hmac.compare_digest`) et échoue si le token configuré est vide.
- Audit live : jeton invalide → 401.
- Limite de taille des documents/questions/historique dans la configuration Pydantic ; pas de purge globale ; suppression ciblée par document.
- FastAPI désactive docs/redoc/openapi (`docs_url=None`, etc.).

### 2.6 Garde-fous production

- Seeders de démonstration (`ChatbotDemoSeeder`, `SimulationDemoSeeder`) refusés en production (`SecurityV1Test`).
- Analyse IA sans configuration ne retombe pas sur un mock en production côté backend, et un `forceMock` est rejeté en production (`SecurityV1Test`).
- Commande de création admin (`create-admin`) à partir de variables d'environnement, testée (`SecurityV1Test`).
- `E2EDatabaseGuard` empêche les tests E2E de cibler une base non dédiée (`E2EDatabaseGuardTest`).

---

## 3. Vulnérabilités et faiblesses identifiées

### 3.1 Tableau priorisé

| ID | Sévérité | Constat | Preuve / localisation | Impact |
|---|---|---|---|---|
| S1 | **P0** | Incohérence services ↔ triggers MySQL `conversation_ia` : `CompanionService` met `idChapitre` pour `COMPAGNON_JEU` si `idSalle` fourni ; `ChatbotService` accepte `idChapitre=null` pour `CHATBOT_COURS` ; triggers exigent respectivement `idChapitre IS NULL` et `NOT NULL`. | `app/Services/AI/CompanionService.php`, `app/Services/AI/ChatbotService.php`, `questlearn_ai_final_v3.sql` lignes ~709-731. Tests SQLite ne déclenchent pas les triggers. | Rejet SQL en production MySQL, conversations compagnon/chatbot inutilisables selon le flux. |
| S2 | **P1** | Cinq routes de génération IA admin sans `throttle:ai-admin` : `generate-chapters-from-pdf`, `generate-lesson`, `generate-lessons-from-pdf`, `generate-content`, `generate-questions`. | `routes/api.php` lignes 135, 147-148, 160, 300 ; limiteur `ai-admin` = 5/min appliqué seulement à 5 autres routes IA. | Abus/coût IA, saturation Ollama/Cloudflare par un admin compromis ou scripté. |
| S3 | **P1** | Absence de throttling dédié sur les endpoints étudiants coûteux/sensibles : `start`, `reponses`, `submit` tentatives, `positioning-test/{id}/submit`, `exams/{id}/start`, `exams/{id}/submit`, `simulations/{id}/attempts`. | `routes/api.php` lignes 377, 407-409, 455, 470-471 (et alias `/student`). | Spam de tentatives/examens, charge DB, possibles abus de logique. |
| S4 | **P1** | **SVG autorisé** dans les ressources images (`mimes:jpg,jpeg,png,webp,gif,svg`) alors que les images de couverture, personnages et salles l'excluent. | `app/Http/Requests/Admin/StoreRessourceRequest.php` et `UpdateRessourceRequest.php` ligne ~26. | Stored XSS si un SVG est servi inline ou ouvert par un navigateur ; risque de parsing. |
| S5 | **P1** | `authorize()` retourne `true` dans **39 FormRequests sur 52** ; l'autorisation repose presque entièrement sur les middlewares de route. | `app/Http/Requests` (52 fichiers, 39 `return true;`). | Défense en profondeur insuffisante ; toute route mal protégée ou réutilisée devient ouverte. |
| S6 | **P1** | Frontend : mocks/fake data persistants même avec `VITE_USE_MOCK_DATA=false` ; `aiAnalysisService` retombe silencieusement sur un mock ; `AdminNotificationsPage` non routée ; écrans admin factices. | `StudentDashboardService`, `StudentGameService`, `aiAnalysisService`, `ChallengeQuestionService`, `ChallengeValidationService`, `NotificationPopover`, `Admin*View`, `AppRoutes.tsx`. | Décisions pédagogiques/admin prises sur des données fictives ; contournement fonctionnel de la vérité backend ; risque de confusion en incident. |
| S7 | **P1** | Configuration IA incohérente et secrets/OAuth en attente : `.env.example` mélange Cloudflare/Gemini/Google, défauts `config/services.php` différents, `CloudflareEmbeddingClient` orphelin, URIs Google OAuth non enregistrées, rotation du secret client Google en attente. | `.env.example`, `config/services.php`, `SalleDefiGenerationService`, `rag_service` config ; contexte projet. | Mauvais fournisseur appelé, erreurs 401/503, fuite de secret potentielle, OAuth cassé en production. |
| S8 | **P1** | Chroma sans authentification ; verrou global `asyncio.Lock` sérialisant Ollama. | `rag_service` (Chroma REST sans auth, loopback), `rag_pipeline`/client Ollama. | Si Chroma est exposé hors loopback, accès direct aux embeddings/documents ; déni de service/qualité de service par sérialisation. |
| S9 | **P1** | Règle « ne pas donner la solution finale » du compagnon IA uniquement dans le prompt système, sans garde-fou de sortie ; appel IA à l'intérieur d'une transaction DB. | `PedagogicalContextService.php` (~67-70), `CompanionService.php` (~88-126). | Contournement par prompt injection ; transaction longue/verrouillage en cas de latence IA. |
| S10 | **P1** | Build production frontend impossible avec la configuration HTTP/localhost actuelle ; absence de tests frontend réels/CI. | `npm run build` → `Production VITE_API_URL must use HTTPS...` ; `frontend/src/tests` mock-only. | Déploiement production risqué/non prouvé, régressions non détectées. |
| S11 | **P2** | Pas de vérification d'email, pas de gestion admin des comptes (suppression/reset), pas de modification profil/mot de passe étudiant. | Routes/contrôleurs auth/admin. | Cycle de vie des comptes incomplet, support utilisateur difficile, risque de comptes non vérifiés. |
| S12 | **P2** | Politiques d'email/mot de passe non harmonisées entre inscription, création admin, reset et profils ; pas de complexité forte documentée. | Requêtes auth/admin. | Incohérence UX/sécurité, comptes créés avec règles différentes. |
| S13 | **P2** | `chat.py` : garde 403 « au moins un cours autorisé » inatteignable (Pydantic `min_length=1` → 422). | `rag_service/app/schemas/chat.py`, `app/api/routes/chat.py`. | Contrat d'erreur incohérent, tests de sécurité superficiels sur ce cas. |
| S14 | **P2** | `HintService.php:38` : `in_array` strict sans cast `(int)` ; `EtudiantDefiResource` pourrait exposer `contenuIndice` si relation chargée sans contrôle. | `app/Services/HintService.php`, `app/Http/Resources/Etudiant/EtudiantDefiResource.php`. | Comportement selon type JSON, fuite potentielle d'indice futur. |
| S15 | **P2** | Dashboard admin en cache 180–300 s sans invalidation ; données temporairement obsolètes après mutation. | Services dashboard/statistiques. | Décisions sur données périmées, confusion après action admin. |
| S16 | **P2** | Démonstration/mocks : `VITE_USE_MOCK_DATA` vrai par défaut dans `.env.example`, mode dev mock sauf `'false'` exact. | `frontend/.env.example`, `services/api`. | Risque de lancer un environnement de démonstration en croyant utiliser l'API réelle. |

### 3.2 Points de sécurité spécifiques Supabase

- Projet hébergé `gqaovftkfqjbrsaneftw` : **aucune écriture** effectuée pendant l'audit.
- Vérifié en lecture seule : lien CLI actif, santé Auth 200, Storage API 200 avec clé secrète, bucket `cours-pdf` existant et privé, aucun utilisateur Auth, base publique vide.
- `config diff` : exactement 2 changements Auth prévus (`auth.site_url`, `auth.additional_redirect_urls`) — en attente d'accord explicite.
- La migration Postgres (`migrer-supabase.ps1` / `scripts/migrate-to-supabase.php`) et la copie de données n'ont pas été exécutées sur l'hébergé ; le dry-run local Postgres 17 a validé 29 migrations et 50 tables. La sauvegarde MySQL existe (`storage/app/questlearn_ai_dump_2026-12-17.sql`).
- **Recommandation :** avant toute écriture hébergée, obtenir l'accord explicite, re-sauvegarder, exécuter en fenêtre contrôlée, vérifier les triggers/fonctions SQL Postgres (les triggers MySQL ne sont pas transposés automatiquement) et ne jamais committer `.env`.

---

## 4. Tests de sécurité exécutés

### 4.1 `SecurityV1Test` — 12 tests verts

- CORS autorisé/refusé ; en-têtes de sécurité et absence HSTS en HTTP ; jeton expiré rejeté ; jeton révoqué après logout rejeté ; rate limit `ai-chat` par utilisateur ; limiteurs nommés enregistrés ; flux reset mot de passe avec révocation des tokens ; seeders démo refusés en production ; analyse IA sans config ne fallback pas en production ; `forceMock` rejeté en production ; commande `create-admin` depuis l'environnement.

### 4.2 `StudentAccessSecurityTest` — 7 tests verts

- Chatbot refuse un chapitre d'un autre cours ; accepte le chapitre du cours publié de l'étudiant.
- Compagnon refuse une salle hors parcours ou verrouillée.
- Appartenance active dans un groupe inactif ne donne pas accès au cours/jeu.
- Mismatch cours/parcours du groupe bloque l'accès.
- Second groupe sur le parcours partagé reste autorisé.

### 4.3 Autres suites de sécurité/ownership vertes

- `RoleAccessTest`, `EtudiantEspaceTest`, `EtudiantJeuTest` (isolation parcours/salles), `EtudiantDefiTest` (pas de bonnes réponses exposées), `EtudiantCoursAccessTest`, `StudentPositionnementTest`, `StudentExamTest`, `GamificationApiTest`, `GamificationProgressionTest`, `ChatbotRagIntegrationTest`, `RagServiceClientTest`, `RagServiceSearchTest`, `SearchCourseContentToolTest`, `AdminRessourceTest`, `RessourceStorageTest`, `E2EDatabaseGuardTest`.
- **Limite :** ces tests s'exécutent sur SQLite et avec des fournisseurs simulés ; ils ne remplacent pas un test d'intrusion ni une validation sur MySQL/HTTPS réel.

---

## 5. Recommandations priorisées (sans implémentation)

### P0 — à traiter avant toute exposition réelle

1. Corriger l'alignement `conversation_ia` (services ↔ triggers) et ajouter un test d'intégration MySQL réel des triggers.
2. Nettoyer le frontend pour qu'aucune donnée mock/fake ne soit affichée lorsque le mode API est actif ; supprimer les fallbacks mock silencieux ; router/corriger les écrans admin critiques.
3. Rendre le build production possible avec une `VITE_API_URL` HTTPS et une configuration de déploiement validée.
4. Mettre en place une gouvernance secrets : rotation du secret Google, enregistrement des URIs, aucun secret en clair, `.env` ignoré, séparation clés serveur/navigateur.

### P1 — avant V1

5. Ajouter `throttle:ai-admin` aux 5 routes de génération IA et des limiteurs dédiés aux tentatives/examens/positionnement.
6. Retirer SVG des ressources ou servir tous les fichiers avec `Content-Disposition: attachment` + `X-Content-Type-Options: nosniff` + type MIME sûr ; idéalement limiter aux formats image raster.
7. Compléter les `authorize()` des FormRequests ou documenter/centraliser la politique d'autorisation ; ajouter des tests d'accès négatifs par route.
8. Compagnon : règle anti-solution avec garde-fou de sortie, appel IA hors transaction, rôles d'historique normalisés, clôture, contexte de salle ; Chroma derrière réseau privé ou auth.
9. Harmoniser la configuration IA (un seul fournisseur/modèle/timeouts cohérents) et vérifier les fournisseurs réels dans un environnement de test.
10. Ajouter vérification d'email, gestion admin des comptes, profil/mot de passe, politiques mot de passe/email uniformes.
11. Mettre en cache/invalidation cohérente des dashboards ; masquer les indices non consultés ; cast `(int)` dans `HintService`.

### P2 — qualité continue

12. Corriger le contrat 403/422 de `chat.py`, ajouter tests de contrat, CI sécurité (lint, tests, audit dépendances), surveillance des logs et alertes.

---

## 6. Conclusion

La sécurité backend de QuestLearn AI bénéficie de bases solides et de tests réels sur les contrôles d'accès, l'ownership et la protection des données étudiantes. Les risques principaux sont moins des failles d'authentification directes que des **angles morts d'intégration et de gouvernance** : triggers MySQL non couverts, throttling incomplet sur l'IA/les tentatives, SVG autorisé, défense en profondeur limitée des FormRequests, configuration IA incohérente et surtout **frontend partiellement factice** pouvant tromper les utilisateurs et les administrateurs.

Aucune correction n'a été appliquée. Les actions P0/P1 sont intégrées au plan ordonné dans `PLAN_DE_DEVELOPPEMENT_V1.md`.
