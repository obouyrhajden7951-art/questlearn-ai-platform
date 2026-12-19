# Plan de développement V1 — QuestLearn AI

**Date :** 17 décembre 2026  
**Objet :** plan ordonné de correction et de complétion vers une V1 fiable, à partir des constats prouvés de l'audit du 17 décembre 2026.  
**Statut d'exécution :** **plan non commencé** — aucune correction de code n'a été appliquée pendant l'audit ; ce document est une proposition à valider avant toute implémentation.  
**Références :** `FONCTIONNALITES_MANQUANTES.md` (détail des manques), `MATRICE_FONCTIONNALITES.md` (statuts), `AUDIT_FONCTIONNEL_COMPLET.md`, `RAPPORT_TESTS_API.md`, `RAPPORT_TESTS_IA_RAG.md`, `RAPPORT_SECURITE.md`.

---

## 1. Principes directeurs

1. **Ne pas réécrire le socle qui fonctionne** : auth Sanctum/rôles, contenu pédagogique nominal, parcours/QCM, examens QCM, chatbot RAG non-streaming, gamification, service FastAPI RAG et dashboards API passent leurs tests et doivent être préservés.
2. **Corriger d'abord les contrats rouges** : les 37 tests non verts (14 erreurs, 23 échecs) sont la définition opérationnelle des P0 ; aucun pilote tant qu'ils ne sont pas verts.
3. **Rendre le frontend digne de confiance** : aucune donnée factice lorsque le mode API est actif, aucun écran admin mort, build production possible.
4. **Valider sur des environnements représentatifs** : SQLite reste utile pour la logique, mais les triggers MySQL, le navigateur réel et les fournisseurs IA doivent être testés dans des environnements isolés dédiés.
5. **Isolation et sécurité** : ne jamais cibler MySQL `questlearn_ai` sans approbation ; aucune écriture Supabase hébergée sans accord explicite (« OK config + migration ») ; aucun secret dans le dépôt ni dans les rapports ; `.env` ignoré par Git.
6. **Pas de commit/push/déploiement** sans autorisation ; pas de force-push ni réécriture d'historique.
7. **Mesurer deux indicateurs séparés** : taux de tests verts (PHPUnit/pytest/frontend) et taux de complétion fonctionnelle (matrice 79 fonctionnalités).

---

## 2. Cible de sortie V1

| Indicateur | État audit (17/12/2026) | Cible V1 |
|---|---|---|
| PHPUnit | 668 tests, 631 verts (94,5 %), 14 erreurs, 23 échecs | **668/668 verts, 0 erreur, 0 échec** ; nouveaux tests triggers MySQL et régressions ajoutés |
| Scénario 23 étapes (isolé) | 22 PASS, 1 PARTIEL, 0 FAIL | **23/23 PASS** (statut brouillon respecté, indexation RAG gérée/actée) |
| pytest RAG | 81 passed, 2 skipped, 0 failed | **≥ 81 passed** ; streaming ajouté si retenu au périmètre + tests dédiés |
| Audit RAG live | Non-streaming OK ; `/v1/chat/stream` 404 | Live non-streaming revalidé ; streaming 200 si retenu ; isolation/auth revalidées |
| Frontend TypeScript/lint | `tsc` OK ; oxlint 0 erreur / 103 warnings | `tsc` OK ; oxlint 0 erreur ; warnings réduits et planifiés |
| Frontend build production | **ÉCHEC** (URL HTTP/localhost) | **Build production OK** avec `VITE_API_URL` HTTPS validée |
| Tests frontend | Scripts mock-only verts | Tests d'intégration/E2E réels ajoutés en CI, séparés des tests mock |
| Validation MySQL réelle | Non testée | Triggers et scénario validés sur **MySQL isolé** (jamais la base principale) |
| E2E navigateur | Non testé (services fermés) | Parcours admin + étudiant exécuté contre API réelle |
| Complétion fonctionnelle (matrice) | 32/79 (40,5 %) FONCTIONNELLE | **P0 corrigés + P1 planifiés** ; cible minimale : 0 DÉFAILLANTE P0, ≥ 55–60 % FONCTIONNELLE, reste tracé/arbitré |
| Sécurité | Socle solide ; écarts P0/P1 | 0 P0 ouvert ; throttling IA/tentatives, SVG, FormRequests durcis |
| Supabase hébergé | Aucune écriture | Étape séparée, uniquement après OK explicite + dry-run et sauvegarde vérifiée |

> Les pourcentages de complétion seront recalculés après chaque lot à partir de la matrice, sans assimiler le taux de tests verts au taux de complétion fonctionnelle.

---

## 3. Séquencement des lots

### Vue d'ensemble

| Lot | Priorité | Contenu | Dépend de | Effort indicatif (j.h) |
|---|---|---|---|---:|
| L0 | Préalable | Cadrage périmètre V1 (streaming, types de défis, leaderboard), environnement de validation isolé, conventions de tests | — | 1–2 |
| L1 | P0 | Positionnement : statut brouillon/publié, diagnostic admin, gating obligatoire | L0 | 4–6 |
| L2 | P0 | Multi-cours : relation/pivot, catalogue étudiant, accès/RAG, activation après affectation | L0 | 3–4 |
| L3 | P0 | Image de couverture cours : routes, stockage privé, validation, accès | L0 | 2–3 |
| L4 | P0 | Vidéos externes `urlExterne` : validation, normalisation, service, téléchargement | L0 | 2–3 |
| L5 | P0 | Défis IA non-QCM : ENIGME, OUVERTE, LIAISON, VIDEO_INTERACTIVE, VRAI_FAUX (backend + correction + frontend) | L0 | 6–9 |
| L6 | P0 | Triggers MySQL `conversation_ia` : alignement services/schéma + test MySQL isolé | L0 | 2–3 |
| L7 | P0 | Frontend fiable : suppression mocks/fallbacks, écrans admin réels, notifications routées, build production | L0 | 6–8 |
| L8 | P1 | Streaming chatbot + annulation (si retenu) | L0, L6 (stabilité chat) | 3–5 |
| L9 | P1 | Compagnon IA : clôture, contexte salle, rôles, hors transaction, garde-fou | L6 | 2–4 |
| L10 | P1 | RAG : indexation à la publication, suivi d'état ; config IA unifiée + contrat 403/422 | L1 | 2–4 |
| L11 | P1 | Gamification : seeders XP/badges ; déblocage TEST_FINAL paramétré ; difficulté ; indices | L0 | 2–3 |
| L12 | P1 | Sécurité transverse : throttling IA/tentatives/examens/positionnement, SVG, FormRequests | — | 3–4 |
| L13 | P1 | Endpoints admin/cycle de vie compte : suppressions, reset admin, settings, profil/mot de passe/avatar, notifications/décisions | L1–L5 (selon entités) | 4–6 |
| L14 | P1 | Nettoyage chapitre/ressources, cache dashboards, OAuth/secrets, SMTP réel | L3, L4 | 2–4 |
| L15 | P1 | Validation réelle : MySQL isolé, E2E navigateur, CI, réduction warnings ; V1 candidate | L1–L14 | 4–6 |
| L16 | P2 | Évolutions/finitions : leaderboard, double récompense, feedback, vérification email, simulation CRUD, observabilité, doc/legacy | L15 | 4–8 |
| L17 | Séparé | Supabase hébergé : `config push` + migration Postgres + copie données **après OK explicite** | L15 + OK utilisateur | 1–2 |

**Total indicatif P0 (L0–L7) : ~25–38 j.h** ; **P1 (L8–L15) : ~22–36 j.h** ; **P2 (L16) : ~4–8 j.h**. Estimations indicatives pour un développeur familier du code, à affiner après cadrage L0 ; elles n'incluent pas les délais d'obtention des accès externes (Google OAuth, Cloudflare, InfinityFree) ni les allers-retours de validation utilisateur.

---

## 4. Détail des lots

### L0 — Préalable : cadrage et environnement de validation

**Objectif :** figer le périmètre V1 et disposer d'un dispositif de validation isolé.

- **Décisions à valider avec le produit/utilisateur :**
  - streaming chatbot retenu en V1 ou différé (impact L8 et le test `ChatbotStreamingTest`) ;
  - types de défis réellement au périmètre V1 (tous ou sous-ensemble ENIGME/OUVERTE/LIAISON/VIDEO_INTERACTIVE/VRAI_FAUX) ;
  - leaderboard et double récompense : V1 ou backlog P2 ;
  - politique de suppression (étudiants, groupes, cours, examens) et de rétention.
- **Environnement :**
  - base **MySQL de test isolée** (nom dédié, jamais `questlearn_ai`) pour valider triggers et scénario ;
  - script/documentation de lancement Apache/Vite/FastAPI/Ollama pour E2E navigateur ;
  - conventions de tests : clair sur ce qui est unitaire/mock vs intégration réelle.
- **Critères de sortie :** décisions consignées ; environnement MySQL isolé et procédure E2E prêts ; aucun code applicatif modifié sans validation.

### L1 — Positionnement (P0)

**Dépend de :** L0.

**Travaux :**
1. Modèle `TestPositionnement` : constantes `STATUT_BROUILLON`/`STATUT_PUBLIE`, champ `statutTestPositionnement` fillable/casté, valeurs par défaut et validation.
2. Requêtes/contrôleur admin : persistance effective du statut demandé ; publication explicite ; diagnostic admin (validation/commentaire/révision) aligné sur le contrat testé.
3. Contrôleur étudiant : ne lister/soumettre que les tests `PUBLIE` du groupe actif ; message/statut clair pour un brouillon.
4. Gating obligatoire : lever `PositionnementRequiredException` (ou équivalent) dans les points d'entrée définis (accès cours/parcours, tentatives, examen final) selon la règle produit ; prévoir exceptions/configuration si un cours n'a pas de test.
5. Correction `TEXTE`/`AUTRE` : préciser barème/critère ou acter la non-correction automatique en V1 ; ne pas laisser un `null` ambigu.
6. Mettre à jour le scénario 23 étapes pour vérifier le statut brouillon puis la publication.
7. Rejouer `AdminPositionnementDiagnosticTest`, `StudentPositionnementPublicationTest`, `StudentPositionnementTest`, scénario.

**Critères d'acceptation :**
- 8 tests positionnement actuellement en erreur deviennent verts ; aucune régression des tests verts.
- Scénario étape 13 = PASS (`BROUILLON` persisté) et l'étudiant ne voit pas le test avant publication.
- Gating effectif prouvé par tests négatifs (cours/parcours/tentative/examen refusés sans positionnement, autorisés après).
- Aucune régression sur le flux QCM positionnement existant.

### L2 — Multi-cours (P0)

**Dépend de :** L0.

**Travaux :**
1. Relation `Groupe::coursAssocies()` et exploitation du pivot `groupe_cours` (synchronisation création/mise à jour groupe, cohérence cours principal/parcours).
2. Route `GET /api/etudiant/cours/catalogue` avec drapeaux d'accès (publié, accessible via pivot).
3. Services d'accès aux cours et périmètre RAG/chatbot : inclure les cours du pivot du groupe actif, sans élargir aux autres cours du même groupe.
4. Flux d'activation : compte inscrit → en attente d'affectation groupe → activation ; vérifier statuts d'appartenance.
5. Rejouer `GroupeMultiCoursCatalogueTest` et tests d'accès/RAG existants.

**Critères d'acceptation :**
- Les **6 erreurs** de `GroupeMultiCoursCatalogueTest` deviennent vertes.
- Un étudiant voit/accède uniquement aux cours publiés autorisés par son pivot ; le chatbot RAG respecte ce périmètre.
- Aucune régression sur le mono-cours (`EtudiantCoursAccessTest`, `StudentAccessSecurityTest`).

### L3 — Image de couverture des cours (P0)

**Dépend de :** L0.

**Travaux :**
1. Enregistrer les routes `/api/admin/cours/{id}/image-couverture` (upload/remplacement/suppression) et `/api/cours/{id}/image-couverture` (lecture privée) derrière `auth:sanctum` + rôle/admin ou contrôle d'accès étudiant.
2. Brancher `ImageCouvertureController` sur le stockage privé ; validation image (sans SVG), taille max, remplacement avec suppression de l'ancien fichier, suppression idempotente.
3. Lecture protégée : admin autorisé, étudiant du groupe/cours publié autorisé, autre groupe/invité refusé, cours brouillon refusé pour étudiant, 404 si absente.
4. Rejouer `AdminCoursImageCouvertureTest`.

**Critères d'acceptation :** les **10 échecs** deviennent verts ; aucun fichier orphelin après remplacement/suppression ; pas d'accès public non authentifié aux couvertures.

### L4 — Vidéos externes `urlExterne` (P0)

**Dépend de :** L0.

**Travaux :**
1. `StoreRessourceRequest`/`UpdateRessourceRequest` : accepter soit fichier soit `urlExterne` (jamais les deux), type vidéo requis, validation URL.
2. `RessourceService` : normalisation YouTube/Vimeo, refus HTTP/domaines non autorisés, stockage/mise à jour `urlExterne`, transition fichier → URL.
3. Téléchargement : refuser le téléchargement d'une vidéo externe ; URL d'embed/lecture sécurisée si prévue.
4. Frontend admin/étudiant : champ URL et rendu vidéo externe si le contrat UI le prévoit (aligné sur L7).
5. Rejouer `ExternalVideoRessourceTest`.

**Critères d'acceptation :** les **7 échecs** deviennent verts ; aucun contournement via URL non autorisée ou fichier+URL ; pas de régression sur `AdminRessourceTest`.

### L5 — Défis IA non-QCM (P0)

**Dépend de :** L0 (et décision de périmètre).

**Travaux :**
1. Modèle/génération : ajouter/corriger `Defi::TYPE_OUVERT` (ou constante alignée sur le schéma) ; corriger `SalleDefiGenerationService`.
2. `TentativeService` : ne plus imposer QCM-only ; gérer démarrage/réponse/soumission selon le type.
3. Correction : ENIGME (QCM), OUVERTE (correction IA contre critères, rejet IA → score 0, persistance du feedback), LIAISON (score uniquement si mapping complet), VIDEO_INTERACTIVE (démarrage/consultation/soumission selon contrat), VRAI_FAUX (libellés, unicité).
4. FormRequests/ressources : accepter les payloads des types retenus sans exposer les bonnes réponses.
5. Frontend : rendu et soumission par type (QCM, texte libre, association, vidéo interactive, vrai/faux) ; supprimer les contournements `jeu==='association'` ; `saveQuestions`/`saveHints` branchés sur l'API.
6. Tests : rejouer `TentativeTypesTest` + ajouter tests de non-régression QCM et sécurité (pas de fuite de solution).

**Critères d'acceptation :** les **4 échecs** deviennent verts (ou périmètre V1 réduit acté et tests adaptés) ; chaque type retenu jouable de bout en bout API + UI ; correction serveur/IA tracée ; aucune régression QCM.

### L6 — Triggers MySQL `conversation_ia` (P0)

**Dépend de :** L0.

**Travaux :**
1. Trancher la source de vérité : le schéma SQL/trigger ou les services. Recommandation : conserver la règle métier claire (`CHATBOT_COURS` lié à un chapitre, `COMPAGNON_JEU` lié à un personnage sans `idChapitre`) et corriger les services ; sinon migration de trigger documentée.
2. Corriger `CompanionService` (ne pas mettre `idChapitre` pour `COMPAGNON_JEU` ; conserver le lien salle par un autre champ/relation si nécessaire) et `ChatbotService` (exiger/garantir `idChapitre` pour `CHATBOT_COURS`).
3. Ajouter un test d'intégration sur **MySQL isolé** exécutant les triggers réels (insert/update des deux types, cas valides/invalides).
4. Rejouer le scénario 23 étapes sur MySQL isolé.

**Critères d'acceptation :** création de conversation chatbot et compagnon (avec et sans salle selon contrat) réussit sur MySQL réel ; triggers non contournés ; test SQLite + test MySQL verts.

### L7 — Frontend fiable et build production (P0)

**Dépend de :** L0 (et L1–L5 pour les écrans concernés).

**Travaux :**
1. Supprimer toute donnée factice en mode API : `StudentDashboardService`, `StudentGameService`, `ChallengeQuestionService`, `ChallengeValidationService`, `NotificationPopover`, `AdminDashboardPage` (`MOCK_USERS_LIST`).
2. Supprimer le fallback mock silencieux de `aiAnalysisService` lorsque le mode API est actif ; afficher une erreur explicite.
3. Brancher ou retirer les écrans admin morts : `AdminChaptersView`, `AdminExamsView`, `AdminStatisticsView`, `AdminSettingsView` (ou les remplacer par les pages réelles existantes).
4. Router `AdminNotificationsPage` (`/admin/notifications`) et corriger le contrat de décision (`students/{id}/challenges/{challengeId}/decision` vs `idNotification`).
5. Rendre `VITE_USE_MOCK_DATA` désactivé par défaut pour les builds de production et aligner `.env.example` ; ne plus activer le mock sauf `'false'` exact de façon surprenante.
6. Corriger l'écran de jeu codé en dur (5 salles), les erreurs avalées, les vues legacy/mojibake prioritaires.
7. Configurer une `VITE_API_URL` HTTPS de production dans la procédure de build et vérifier `npm run build`.

**Critères d'acceptation :** avec `VITE_USE_MOCK_DATA=false`, aucune donnée factice n'apparaît ; les parcours admin critiques utilisent l'API réelle ; notifications accessibles ; `npm run build` réussit sans contourner le contrôle HTTPS ; `tsc -b` OK ; pas de régression fonctionnelle.

---

### L8 — Streaming chatbot et annulation (P1, si retenu)

**Dépend de :** L0, L6.

- **FastAPI :** endpoint `/v1/chat/stream` (SSE) réutilisant pipeline/auth/isolation ; événements tokens/sources/fin/erreur ; ne pas persister de message partiel corrompu.
- **Laravel :** route `/api/etudiant/ai/course-conversations/{id}/messages/stream` avec mêmes contrôles d'accès ; persistance de l'échange complet ou vide en cas d'erreur ; limiteur `ai-chat`.
- **Frontend :** consommation SSE, rendu progressif, bouton stop (`AbortController`), états d'erreur.
- **Tests :** `ChatbotStreamingTest` (2 tests) + tests live isolés ; audit live vérifie 200 et absence de fuite.
- **Critères :** 2 tests verts ; live streaming OK ; annulation sans message fantôme ; non-streaming préservé.

### L9 — Compagnon IA (P1)

**Dépend de :** L6.

- Ajouter route de clôture compagnon (contrôle propriétaire/type).
- Injecter le contexte de salle/mission (`idSalle`) dans le prompt.
- Normaliser les rôles d'historique au format chat du fournisseur.
- Sortir l'appel IA de la transaction DB (transaction courte pour la persistance).
- Ajouter un garde-fou de sortie anti-solution (au minimum filtrage/consigne vérifiable + tests).
- **Critères :** tests `AIChatbotCompanionTest` étendus (clôture, contexte, rôles, anti-solution) verts ; scénario étape 21 OK.

### L10 — RAG : indexation publication et configuration IA (P1)

**Dépend de :** L1 (pour statut publié si couplé), L2 (périmètre groupes/cours).

- Déclencher l'indexation (ou job de rattrapage) au moment de la publication d'un cours ; rendre l'état visible (commande/endpoint/statut) et idempotent.
- Unifier la configuration IA : fournisseur/modèle/base URL/timeouts cohérents entre `.env.example`, `config/services.php`, services Laravel et `rag_service/.env.example` ; traiter `CloudflareEmbeddingClient` (brancher ou supprimer).
- Ajouter fallback/erreurs claires et borne de coût.
- Corriger le contrat `chat.py` (403 vs 422) et ajouter test.
- Valider en réel un fournisseur Cloudflare/xAI dans un environnement de test encadré.

**Critères :** upload brouillon + publication déclenche l'indexation (ou job tracé) et scénario étape 5/12 cohérent ; tests `RagAutoIndexingTest`, `RagCourseIndexingTest`, `ChatbotRagIntegrationTest` + nouveaux tests verts ; configuration cohérente contrôlée par test.

### L11 — Gamification et progression paramétrable (P1)

**Dépend de :** L0.

- Créer les seeders de règles XP et de badges (idempotents, non exécutés sur base principale sans accord ; garde production).
- Rendre le déblocage `TEST_FINAL` paramétrable selon la taille/configuration du parcours (ne plus imposer 5 niveaux en dur).
- Faire consommer `DifficultyTrackingService` par la génération/choix des défis ou documenter le report.
- Durcir `HintService` (cast `(int)`) et `EtudiantDefiResource` (masquer `contenuIndice` non consulté).
- **Critères :** tests gamification verts + nouveaux tests seeders/déblocage/indices ; scénario étape 20 inchangé.

### L12 — Sécurité transverse (P1)

**Dépend de :** aucun (peut avancer en parallèle).

- Ajouter `throttle:ai-admin` aux 5 routes de génération IA manquantes.
- Ajouter des limiteurs dédiés aux tentatives (`start`/`reponses`/`submit`), soumission positionnement, `exams/{id}/start|submit`, `simulations/{id}/attempts`.
- Retirer SVG des ressources ou forcer téléchargement sûr + `nosniff`/type MIME ; limiter aux images raster.
- Compléter les `authorize()` des FormRequests (39/52) ou centraliser la politique ; ajouter tests d'accès négatifs par route.
- Revoir Chroma (auth ou réseau privé strict) et documenter le verrou global Ollama.
- **Critères :** tests de rate limit par limiteur ; test upload SVG refusé/servi en attachment ; tests d'accès négatifs ; `SecurityV1Test` et `StudentAccessSecurityTest` verts.

### L13 — Endpoints admin, cycle de vie des comptes et notifications (P1)

**Dépend de :** L1–L5 selon entités.

- Suppression étudiant/groupe/cours/examen (avec règles d'intégrité, protection des données liées et confirmation) ; reset mot de passe admin étudiant.
- Endpoints profil étudiant : modification, changement de mot de passe, avatar, suppression de compte (ou décision de report actée).
- Paramètres plateforme : API réelle et écran branché, ou retrait de l'écran factice.
- Notifications/décisions : alignement contrat route/contrôleur, invalidation cache dashboards après mutation.
- **Critères :** routes + tests CRUD/sécurité/ownership ; aucune suppression destructive non protégée ; notifications fonctionnelles ; pas de régression sur tests admin existants.

### L14 — Nettoyage chapitre/ressources, cache, OAuth et SMTP (P1)

**Dépend de :** L3, L4.

- Suppression de chapitre : nettoyage transactionnel des ressources orphelines et fichiers (en préservant les fichiers partagés).
- Invalidation/versionnement des caches dashboard (180–300 s).
- Google OAuth : enregistrement des URIs de redirection, rotation du secret client (procédure documentée hors dépôt), test du flux réel dans un environnement de test.
- Tester le transport SMTP réel du reset mot de passe (environnement de test).
- **Critères :** tests de suppression/nettoyage ; cache invalidé après mutation ; OAuth testé en réel si accès disponible, sinon statut NON TESTÉ tracé ; email reset reçu en test.

### L15 — Validation réelle, CI et V1 candidate (P1)

**Dépend de :** L1–L14.

- Exécuter PHPUnit sur SQLite : objectif 668+ tests verts, 0 échec/erreur ; ajouter les tests de non-régression P0.
- Exécuter le scénario 23 étapes sur **MySQL isolé** avec triggers réels : objectif 23 PASS (ou écarts documentés).
- Démarrer Apache/Vite/FastAPI/Ollama en environnement de test et exécuter un E2E navigateur réel admin + étudiant (compléter par Playwright/Cypress ou équivalent si retenu).
- Ajouter une CI : lint, tsc, tests PHPUnit/pytest, build production (avec configuration HTTPS de test), scripts frontend clairement séparés mock vs intégration.
- Réduire les 103 avertissements oxlint (au moins les critiques) ; évaluer passage progressif `tsconfig` strict.
- Recalculer la matrice fonctionnelle et mettre à jour les rapports.

**Critères de sortie V1 candidate :**
- 0 P0 ouvert ; 0 test rouge PHPUnit/pytest ; build production OK ; E2E navigateur réel vert sur le parcours nominal ; triggers MySQL validés sur base isolée ; aucun mock affiché en mode API ; sécurité P0/P1 traitée.
- Note de synthèse mise à jour avec deux indicateurs distincts (taux de tests vs complétion fonctionnelle).

### L16 — P2 : évolutions et finitions (post-V1 candidate ou selon arbitrage)

- Leaderboard/classement et double récompense : décision produit ; si retenu, conception (anti-triche, agrégation) + tests.
- Feedback/explication pédagogique par question : schéma + génération/affichage + tests.
- Vérification d'email : schéma, envoi, endpoints, UX + tests.
- Simulation : mise à jour/suppression/regénération + tests.
- Observabilité : logs structurés, métriques IA/RAG, alertes, audit log admin, procédure sauvegarde/restauration testée.
- Qualité/doc : `tsconfig` strict, bundle (code splitting), accessibilité, suppression vues legacy/mojibake, documentation alignée (streaming/statuts), alias `/student`.

### L17 — Intégration Supabase hébergée (étape séparée, après accord explicite)

**Ne fait pas partie du lot de corrections sans OK utilisateur explicite.** Prérequis : V1 candidate validée + accord écrit (« OK config + migration ») + sauvegarde MySQL fraîche vérifiée.

- **Config push :** exactement 2 changements Auth (`auth.site_url` = `https://questlearn-ai.idelhamza393.workers.dev`, `auth.additional_redirect_urls`) ; dry-run confirmé avant.
- **Migration Postgres + copie de données :** exécuter `migrer-supabase.ps1` (29 migrations, copie 50 tables, skip `migrations`, booléens littéraux) sur projet `gqaovftkfqjbrsaneftw`.
- **Points de vigilance :**
  - les triggers MySQL (`conversation_ia`, étoiles, salles, etc.) ne sont pas transposés automatiquement : décider de leur équivalent Postgres/fonctions ou de leur prise en charge applicative, et tester ;
  - sauvegarde avant écriture, journalisation, vérification des comptages et des contraintes après copie ;
  - bucket `cours-pdf` déjà présent privé ; ne pas écraser de données hébergées sans inventaire (base actuellement vide, 0 utilisateur Auth) ;
  - ne jamais committer `.env` ; clé secrète réservée au serveur.

---

## 5. Matrice de dépendances simplifiée

```text
L0 Cadrage
 ├─ L1 Positionnement ──────────────┬─ L10 RAG publication/config
 ├─ L2 Multi-cours ─────────────────┤
 ├─ L3 Image couverture ──┐         ├─ L13 Endpoints admin/comptes
 ├─ L4 Vidéos externes ───┼─ L14
 ├─ L5 Défis non-QCM ─────┘         │
 ├─ L6 Triggers MySQL ──┬─ L8 Streaming
 │                      └─ L9 Compagnon
 ├─ L7 Frontend fiable
 ├─ L11 Gamification/progression
 ├─ L12 Sécurité transverse (parallèle)
 └─ L15 Validation réelle/CI (après L1–L14)
       ├─ L16 P2 (post-V1 candidate)
       └─ L17 Supabase hébergé (après OK explicite)
```

---

## 6. Risques et parades

| Risque | Probabilité | Impact | Parade |
|---|---|---|---|
| Régression sur le socle qui passe (631 tests verts, scénario 22 PASS) | Moyenne | Élevé | Exécuter PHPUnit complet après chaque lot ; ne pas refactorer hors périmètre ; scénario 23 étapes rejoué régulièrement. |
| Les corrections P0 ne tiennent pas sur MySQL réel (triggers, contraintes, types) | Moyenne | Élevé | Base MySQL isolée dédiée + tests de triggers dès L1/L6 ; ne jamais utiliser MySQL `questlearn_ai`. |
| Indisponibilité fournisseurs IA (Cloudflare/xAI/Ollama) | Moyenne | Moyen | Tests avec fakes comme filet ; tests live encadrés et marqués NON TESTÉS si indisponibles ; timeouts/erreurs clairs. |
| Scope creep (streaming, leaderboard, double récompense, vérification email) | Élevée | Moyen | Décisions L0 ; backlog P2 explicite ; ne pas bloquer les P0. |
| Mocks frontend masquent des régressions | Élevée | Élevé | Suppression fallbacks en mode API ; E2E navigateur réel ; tests séparés mock vs intégration. |
| Écriture accidentelle sur Supabase hébergé / MySQL principal | Faible | Critique | Aucune commande d'écriture hébergée sans OK explicite ; garde-fous `E2EDatabaseGuard` ; sauvegardes ; dry-runs. |
| Secret/OAuth manquant bloque la validation réelle | Moyenne | Moyen | Documenter comme NON TESTÉ ; procédure de rotation/enregistrement URIs hors dépôt ; ne pas demander de secret dans le chat. |
| Temps sous-estimé (estimations indicatives) | Moyenne | Moyen | Replanifier après L0 et après chaque lot ; suivi des critères d'acceptation. |

---

## 7. Ordre d'exécution recommandé (résumé opérationnel)

1. **L0** : cadrer le périmètre et préparer MySQL isolé + procédure E2E.
2. **L1** (positionnement) puis **L2** (multi-cours) : les deux plus gros contrats rouges et impacts transverses.
3. **L3** (couverture), **L4** (vidéos externes), **L6** (triggers MySQL) : corrections ciblées à fort effet démonstratif.
4. **L5** (défis non-QCM) : chantier backend + frontend le plus large ; parallélisable avec L7.
5. **L7** (frontend fiable + build production) : indispensable avant toute démonstration.
6. **L12** (sécurité transverse) en parallèle des lots précédents.
7. **L8–L11, L13–L14** : compléments P1.
8. **L15** : validation réelle, CI, V1 candidate et mise à jour de la matrice.
9. **L16** : P2 selon arbitrage.
10. **L17** : Supabase hébergé uniquement après accord explicite, dry-run et sauvegarde.

---

## 8. Conditions d'arrêt et critères de non-livraison

La V1 ne doit pas être déclarée livrable si l'un des points suivants subsiste :
- un test PHPUnit/pytest en échec ou en erreur ;
- un P0 de `FONCTIONNALITES_MANQUANTES.md` ouvert ;
- un écran affichant des données factices en mode API ;
- un build production frontend en échec ;
- les triggers MySQL non testés ou incohérents avec les services ;
- aucun E2E navigateur réel exécuté ;
- une écriture hébergée effectuée sans accord explicite ou sans sauvegarde.

---

## 9. Prochaine action immédiate (en attente d'autorisation)

1. Valider les décisions de périmètre **L0** (streaming, types de défis, leaderboard/double récompense, politique de suppression).
2. Donner l'autorisation de démarrer les corrections par **L1** (positionnement), ou un autre lot choisi.
3. Pour Supabase hébergé uniquement : donner un accord explicite distinct (« OK config + migration ») après rappel des 2 changements Auth et du workflow migration.

Aucune correction de code, aucun commit/push/déploiement, aucune écriture Supabase hébergée n'a été effectué dans le cadre de cet audit.
