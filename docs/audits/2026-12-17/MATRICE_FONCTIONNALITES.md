# Matrice des fonctionnalités — QuestLearn AI

**Date de l'audit :** 17 décembre 2026  
**Périmètre :** backend Laravel, API REST, service RAG FastAPI, frontend React/Vite, configuration et tests automatisés.  
**Mode :** audit en lecture seule du code applicatif ; tests isolés (PHPUnit SQLite `:memory:`, pytest, services temporaires Chroma/FastAPI) ; aucune écriture sur MySQL `questlearn_ai`, aucune écriture sur Supabase hébergé, aucune correction de code.

## 1. Définition des statuts

| Statut | Signification retenue dans cet audit |
|---|---|
| **FONCTIONNELLE** | Comportement principal implémenté et validé par au moins un test automatisé réel ou une exécution isolée reproductible. Les limites connues sont signalées dans la colonne preuve. |
| **PARTIELLE** | Le socle existe et une partie fonctionne, mais un sous-flux important manque, n'est pas branché, dépend d'un fournisseur non vérifié en réel, ou reste limité à un mock. |
| **DÉFAILLANTE** | Fonctionnalité présente mais en échec concret : test rouge, route absente alors que le contrat l'exige, erreur d'exécution, incohérence de schéma/trigger ou données factices exposées comme réelles. |
| **NON TESTÉE** | Fonctionnalité ou intégration non vérifiée dans les conditions réelles pendant l'audit (service arrêté, dépendance externe indisponible, écriture hébergée non autorisée). |
| **ABSENTE** | Aucune implémentation exploitable identifiée dans le code ou les routes. |

> **Important :** le taux de réussite des tests PHPUnit (94,5 %) mesure la proportion de tests verts, pas le taux de complétion fonctionnelle. Deux notions sont volontairement séparées dans ce rapport.

## 2. Vue d'ensemble par module

| Module | Intitulé | FONCTIONNELLE | PARTIELLE | DÉFAILLANTE | NON TESTÉE | ABSENTE | Total |
|---|---|---:|---:|---:|---:|---:|---:|
| A | Authentification, comptes et sessions | 5 | 1 | 0 | 0 | 2 | 8 |
| B | Administration des étudiants et groupes | 4 | 2 | 1 | 0 | 2 | 9 |
| C | Contenu pédagogique | 5 | 3 | 2 | 0 | 0 | 10 |
| D | Test de positionnement | 2 | 2 | 2 | 0 | 1 | 7 |
| E | Parcours étudiant, escape game et défis | 5 | 2 | 2 | 0 | 1 | 10 |
| F | Examens finaux | 2 | 2 | 0 | 0 | 2 | 6 |
| G | IA pédagogique, RAG et outils IA | 3 | 2 | 2 | 0 | 1 | 8 |
| H | Gamification | 4 | 0 | 0 | 0 | 3 | 7 |
| I | Simulation, reporting et tableaux de bord | 2 | 2 | 0 | 0 | 0 | 4 |
| J | Interface, sécurité transverse et livraison | 0 | 3 | 3 | 3 | 1 | 10 |
| **Total** | | **32** | **19** | **12** | **3** | **13** | **79** |
| **Pourcentage** | | **40,5 %** | **24,1 %** | **15,2 %** | **3,8 %** | **16,5 %** | **100 %*** |

\* Total arrondi à 100,1 % en raison des arrondis à une décimale.

**Lecture :** 32 fonctionnalités sur 79 (40,5 %) sont fonctionnelles de manière démontrée ; 19 (24,1 %) sont partielles ; 12 (15,2 %) sont défaillantes ; 3 (3,8 %) n'ont pas pu être testées en conditions réelles ; 13 (16,5 %) sont absentes.

## 3. Matrice détaillée

### Module A — Authentification, comptes et sessions

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| A1 | Inscription étudiant par API (`POST /api/auth/register`) | FONCTIONNELLE | `RegisterTest` (6 tests verts), rôle ADMIN ignoré, validation email/mot de passe. | P1 |
| A2 | Connexion, déconnexion et profil courant (`/auth/login`, `/auth/logout`, `/auth/me`) | FONCTIONNELLE | `LoginTest`, `LogoutTest`, `MeTest` verts ; scénario 23 étapes étapes 1 et 14. | P0 |
| A3 | Contrôle des rôles ADMIN/ETUDIANT, compte actif, expiration et révocation de jeton | FONCTIONNELLE | `RoleAccessTest`, `EtudiantEspaceTest`, `SecurityV1Test` verts ; middlewares `auth:sanctum`, `active`, `role`. | P0 |
| A4 | Mot de passe oublié et réinitialisation par email (backend) | FONCTIONNELLE | `SecurityV1Test` (Notification fake, token révoqué après reset) ; transport SMTP réel non vérifié. | P1 |
| A5 | Connexion Google OAuth | PARTIELLE | `GoogleAuthTest` vert avec HTTP simulé ; URIs de redirection Google non enregistrées et rotation du secret client en attente. | P1 |
| A6 | Consultation du profil étudiant (`GET /api/etudiant/profil`) | FONCTIONNELLE | `EtudiantEspaceTest` vert ; étape 15 du scénario (endpoints étudiant). | P2 |
| A7 | Modification du profil, changement de mot de passe, avatar, suppression de compte | ABSENTE | Aucune route/contrôleur dédié ; `UtilisateurController` n'expose que `me()`. | P1 |
| A8 | Vérification d'adresse email | ABSENTE | Aucun champ/flux de vérification dans les routes ou contrôleurs auth. | P2 |

### Module B — Administration des étudiants et groupes

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| B1 | Création, liste, détail, modification et activation/désactivation des étudiants | FONCTIONNELLE | `AdminEtudiantTest` (11 tests verts) ; étapes 10 du scénario. | P0 |
| B2 | Suppression définitive d'un étudiant et réinitialisation admin de son mot de passe | ABSENTE | Aucune route `DELETE /admin/etudiants/{id}` ni reset admin dans `routes/api.php`. | P1 |
| B3 | CRUD groupes et affectation/retrait/changement d'étudiant avec historique | FONCTIONNELLE | `AdminGroupeTest` (10 tests verts) ; étapes 9 et 11 du scénario, appartenance `ACTIF`. | P0 |
| B4 | Groupe multi-cours, catalogue des cours accessibles et activation après affectation | DÉFAILLANTE | `GroupeMultiCoursCatalogueTest` : 6 erreurs (`Groupe::coursAssocies()` absent, route catalogue absente, pivot non exploité). | P0 |
| B5 | Notifications administratives et décisions administratives | PARTIELLE | Routes et tests de décision présents ; page `AdminNotificationsPage` non routée dans `AppRoutes.tsx` ; route `students/{id}/challenges/{challengeId}/decision` incohérente avec `storeDecision` ; `NotificationPopover` factice. | P1 |
| B6 | Feedback utilisateurs et commentaires étudiants, consultation admin | FONCTIONNELLE | `UserFeedbackTest`, `CommentairesTest` verts ; route `GET /api/admin/feedback`. | P2 |
| B7 | Paramètres généraux de la plateforme (écran admin) | ABSENTE | `AdminSettingsView` est un écran local factice (état React, aucune API) ; aucune route de configuration. | P2 |
| B8 | API tableau de bord et statistiques admin (global, groupes, étudiants, défis, historique) | FONCTIONNELLE | `AdminDashboardTest` (15 tests verts) ; étape 23 du scénario (dashboard/statistiques/tentatives). | P1 |
| B9 | Écrans admin de tableau de bord et statistiques | PARTIELLE | `AdminDashboardPage` utilise encore `MOCK_USERS_LIST` pour certaines cartes ; `AdminStatisticsView` contient des valeurs codées en dur ; cache 180–300 s sans invalidation. | P1 |

### Module C — Contenu pédagogique

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| C1 | CRUD cours, publication et archivage | FONCTIONNELLE | `AdminCoursTest` (6 tests verts) ; étapes 2 et 12 du scénario (`BROUILLON` → `PUBLIE`). | P0 |
| C2 | Image de couverture des cours (upload, remplacement, suppression, affichage privé) | DÉFAILLANTE | `AdminCoursImageCouvertureTest` : 10 échecs ; routes `/api/admin/cours/{id}/image-couverture` et `/api/cours/{id}/image-couverture` absentes (404) alors que `ImageCouvertureController` existe. | P0 |
| C3 | CRUD chapitres et objectifs pédagogiques | FONCTIONNELLE | `AdminChapitreTest`, `AdminObjectifTest` verts ; étape 3 du scénario. | P0 |
| C4 | CRUD leçons | FONCTIONNELLE | `AdminLeconTest` vert ; étape 4 du scénario. | P0 |
| C5 | Upload, téléchargement et suppression de ressources fichiers (PDF, images, vidéos) | FONCTIONNELLE | `AdminRessourceTest` (8 tests verts) ; étapes 5 et 16 du scénario. SVG accepté dans `StoreRessourceRequest` (voir sécurité). | P0 |
| C6 | Vidéos externes par URL (YouTube, Vimeo, etc.) | DÉFAILLANTE | `ExternalVideoRessourceTest` : 7 échecs ; `Store/UpdateRessourceRequest` exigent un fichier ; `urlExterne` n'est pas pris en charge par le service. | P0 |
| C7 | Accès étudiant aux cours, chapitres, leçons et téléchargement de ressources | FONCTIONNELLE | `EtudiantCoursAccessTest` (5 tests verts) ; étape 16 du scénario (liste, détail, chapitre, leçon, téléchargement PDF). | P0 |
| C8 | Indexation RAG automatique à l'upload/mise à jour/publication | PARTIELLE | `RagAutoIndexingTest` vert, mais l'indexation est ignorée pour un cours non publié et la publication ne déclenche pas de réindexation ; étape 5 du scénario : aucun appel RAG au upload brouillon. | P1 |
| C9 | Génération IA de chapitres/leçons depuis PDF et contenu de leçon | PARTIELLE | Tests avec fournisseur simulé ; dépend de Cloudflare/LLM externe non vérifié en réel ; pas de fallback ; 5 routes de génération sans `throttle:ai-admin`. | P1 |
| C10 | Suppression d'un chapitre avec nettoyage complet des ressources et fichiers associés | PARTIELLE | Suppression d'un chapitre pouvant laisser des ressources de chapitre orphelines (constat statique sur le service de suppression). | P1 |

### Module D — Test de positionnement

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| D1 | CRUD des tests de positionnement admin, questions et options | FONCTIONNELLE | `AdminPositionnementTest` (6 tests verts) ; étape 13 du scénario : création test + question/QCM en HTTP 201. | P0 |
| D2 | Workflow brouillon/publié du test de positionnement | DÉFAILLANTE | `AdminPositionnementDiagnosticTest` (6 erreurs), `StudentPositionnementPublicationTest` (2 erreurs) ; constantes `STATUT_BROUILLON`/`STATUT_PUBLIE` absentes du modèle ; étape 13 : statut `BROUILLON` demandé mais persisté `PUBLIE`. | P0 |
| D3 | Consultation et soumission étudiant QCM, calcul score/niveau, anti-doublon et isolation groupe | FONCTIONNELLE | `StudentPositionnementTest` (8 tests verts) ; étape 14 : submit 201, niveau `AVANCE`, résultat privé. | P0 |
| D4 | Diagnostic admin : validation, commentaire et révision | DÉFAILLANTE | `AdminPositionnementDiagnosticTest` : 6 erreurs, dont constantes de statut manquantes ; la fonctionnalité ne peut pas être exécutée par les tests de contrat. | P0 |
| D5 | Positionnement obligatoire avant l'accès au parcours aux examens | ABSENTE | `PositionnementRequiredException` n'est jamais levée ; aucun contrôle dans `EtudiantCoursService`, `ProgressionService`, `TentativeService` ou `StudentExamController`. | P0 |
| D6 | Génération IA de questions de positionnement et fallback | PARTIELLE | `PositionnementAiGenerationTest` avec IA simulée ; brouillon IA non persisté pour les questions QCM, fallback absent. | P1 |
| D7 | Correction des questions de positionnement TEXTE/AUTRE | PARTIELLE | `PositionnementCorrectionService` laisse `estCorrecteReponseTest = null` pour ces types ; pas de correction/critère exploitable. | P1 |

### Module E — Parcours étudiant, escape game et défis

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| E1 | CRUD parcours, étapes ordonnées et salles de jeu | FONCTIONNELLE | `AdminParcoursTest`, `AdminEtapeParcoursTest`, `AdminSalleTest` verts ; étapes 6 à 8 du scénario. | P0 |
| E2 | CRUD personnages IA admin et choix définitif du personnage par l'étudiant | FONCTIONNELLE | `AdminPersonnageIATest`, `EtudiantJeuTest` verts ; étape 17 : personnage créé, choix 201. | P0 |
| E3 | Initialisation de progression, déblocage séquentiel des salles et fin de parcours | FONCTIONNELLE | `EtudiantJeuTest`, `ParcoursSalleCompletE2ETest` vert ; étape 19–20. | P0 |
| E4 | Consultation parcours, défis et indices sans exposition des bonnes réponses | FONCTIONNELLE | `EtudiantDefiTest` (6 tests verts), `EtudiantJeuTest` ; étape 17/19. | P0 |
| E5 | Tentative QCM : démarrage, réponse, soumission, anti-rejeu, règle des 3 échecs | FONCTIONNELLE | `TentativeCorrectionTest`, `GamificationProgressionTest` verts ; étape 19 : tentative `REUSSIE`, score 10. | P0 |
| E6 | Défis ENIGME, LIAISON/ASSOCIATION et VIDEO_INTERACTIVE jouables | DÉFAILLANTE | `TentativeTypesTest` : 4 échecs (422 au lieu de 200) ; `TentativeService` impose QCM-only (`lignes 48/137`) ; `DefiCorrectionService` limité au QCM. | P0 |
| E7 | Défi OUVERTE avec réponse libre et correction IA | DÉFAILLANTE | `SalleDefiGenerationService` utilise `Defi::TYPE_OUVERT` inexistant (erreur fatale) ; aucune correction IA de défi ouvert dans le flux ; test `TentativeTypesTest` en échec. | P0 |
| E8 | Défi VRAI_FAUX | PARTIELLE | Généré comme QCM avec `format=VRAI_FAUX`, jouable via le flux QCM, mais libellés Vrai/Faux non vérifiés et collision d'unicité avec QCM (`DefiService`). | P1 |
| E9 | Déblocage du TEST_FINAL et adaptation de difficulté | PARTIELLE | `ProgressionService` exige exactement 5 niveaux terminés pour le test final ; `DifficultyTrackingService` n'est pas consommé par la génération de défis. | P1 |
| E10 | Explication/feedback pédagogique par question et par réponse | ABSENTE | Aucun champ `explication` dans `question_defi`/`reponse_etudiant` ; les ressources étudiantes n'exposent pas de feedback explicatif. | P2 |

### Module F — Examens finaux

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| F1 | CRUD examen admin, questions QCM, publication et désactivation | FONCTIONNELLE | `AdminExamTest` (9 tests verts) ; étape 22 : création, question, publication. | P0 |
| F2 | Passage étudiant QCM : accès groupe, démarrage, soumission, durée, anti-triche IDs, note masquée avant publication | FONCTIONNELLE | `StudentExamTest` (13 tests verts) ; étapes 22 et 23 du scénario. | P0 |
| F3 | Workflow correction IA, validation humaine et publication du résultat | PARTIELLE | `AdminExamTest` et étape 23 verts avec fournisseur IA simulé ; appel IA externe non vérifié en conditions réelles ; types TEXTE/CODE/AUTRE partiellement couverts. | P1 |
| F4 | Contrôle de prérequis parcours/positionnement avant l'examen final | ABSENTE | `StudentExamController` vérifie l'accès groupe/cours mais pas la complétion du parcours ni le positionnement. | P0 |
| F5 | Suppression d'un examen et regénération | ABSENTE | Aucune route `DELETE /admin/exams/{id}` ; pas de regénération d'examen. | P1 |
| F6 | Correction de bout en bout des questions non-QCM (TEXTE/CODE/AUTRE) | PARTIELLE | Les types sont acceptés à la création et `ExamCorrectionService` prévoit une correction IA, mais le parcours réel reste dépendant du fournisseur et n'est pas validé par un test réel complet. | P1 |

### Module G — IA pédagogique, RAG et outils IA

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| G1 | Chatbot cours RAG non-streaming : conversation, messages, sources autorisées, historique, clôture | FONCTIONNELLE | `AIChatbotCompanionTest`, `ChatbotRagIntegrationTest`, `SecurityV1Test`, `StudentAccessSecurityTest` verts ; étape 21 : conversation 201, message 200, 1 source ; clôture route existante. | P0 |
| G2 | Streaming du chatbot (tokens SSE, persistance, annulation côté client) | ABSENTE | `ChatbotStreamingTest` : 2 échecs (routes `/course-conversations/{id}/messages/stream` et FastAPI `/v1/chat/stream` absentes, 404) ; aucun `EventSource`/`AbortController` côté React ; audit live `/v1/chat/stream` → 404. | P1 |
| G3 | Compagnon IA de jeu : conversation, messages, personnage choisi, accès salle | PARTIELLE | `AIChatbotCompanionTest` vert en SQLite ; étape 21 : compagnon 201 + 200 avec IA simulée. Limites : aucune route de clôture compagnon, contexte de salle jamais injecté dans le prompt, règle anti-solution dans le prompt seulement, appel IA dans une transaction. | P1 |
| G4 | Cohérence du compagnon IA avec les triggers MySQL `conversation_ia` | DÉFAILLANTE | `CompanionService` renseigne `idChapitre` pour `COMPAGNON_JEU` quand une salle est fournie, alors que `trg_before_insert_conversation_ia` exige `idChapitre IS NULL` pour ce type ; `ChatbotService` accepte `idChapitre=null` alors que le trigger l'interdit pour `CHATBOT_COURS`. Les tests SQLite ne déclenchent pas ces triggers. | P0 |
| G5 | Service FastAPI RAG : health, upsert/suppression documents, recherche, authentification Bearer | FONCTIONNELLE | pytest : 81 passed, 2 skipped ; audit live isolé : health/upsert/upsert idempotent/search/delete en HTTP 200 ; jeton invalide 401 ; suppression puis recherche vide. | P0 |
| G6 | Chat RAG live avec Ollama et Chroma, filtrage et isolation des sources | FONCTIONNELLE | `ChatbotRagIntegrationTest`, `RagServiceClientTest`, `RagServiceSearchTest` verts ; audit live : `/v1/chat` 200, réponse correcte, score 0.7621, aucune fuite sur autre groupe/cours/chapitre. | P0 |
| G7 | Analyse pédagogique IA admin, agent IA admin et suivi difficultés/maîtrise | PARTIELLE | Tests backend avec HTTP simulé (`AIAnalysisTest`, `AgentApiTest`, `SearchCourseContentToolTest`) verts ; fournisseur Cloudflare réel non vérifié ; `aiAnalysisService` frontend retombe silencieusement sur un mock en cas d'erreur. | P1 |
| G8 | Configuration IA unifiée (fournisseurs, modèles, timeouts, embeddings) | DÉFAILLANTE | `.env.example` annonce `AI_PROVIDER=cloudflare` avec `AI_MODEL=gemini-3.5-flash` ; `config/services.php` par défaut `gemini` ; `SalleDefiGenerationService` ignore `AI_PROVIDER` et exige la configuration agent Cloudflare ; `CloudflareEmbeddingClient` non branché ; timeouts/seuils par défaut divergents entre `.env`, config et RAG. | P1 |

### Module H — Gamification

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| H1 | Dotation initiale de 5 étoiles, solde, débit indice/échec, jamais négatif | FONCTIONNELLE | `GamificationProgressionTest` vert ; étape 20 : endpoints étoiles 200. | P0 |
| H2 | Moteur XP serveur (règles actives, montants serveur, idempotence) et API/historique | FONCTIONNELLE | `XPServiceTest`, `XPEventIntegrationTest`, `GamificationApiTest` verts ; étape 20 : XP et historique 200. | P1 |
| H3 | Moteur de badges (7 codes), attribution serveur non bloquante et API | FONCTIONNELLE | `BadgeServiceTest`, `BadgeEventIntegrationTest`, `BadgeStructureTest`, `GamificationApiTest` verts. | P1 |
| H4 | Jeux de données initiaux des règles XP et badges | ABSENTE | Aucun seeder de règles XP/badges dans `database/seeders` (seuls `ChatbotDemoSeeder` et `SimulationDemoSeeder` existent) ; tables vides → XP ignoré et badges indisponibles sur déploiement neuf. | P1 |
| H5 | Classement / leaderboard étudiant | ABSENTE | Aucune route, contrôleur, service ou composant de classement. | P2 |
| H6 | Double récompense / double XP | ABSENTE | Aucune règle, colonne ou logique de double récompense. | P2 |
| H7 | Statistiques de gamification étudiant et consultation admin | FONCTIONNELLE | `GamificationApiTest` (11 tests verts) ; étape 20 du scénario. | P1 |

### Module I — Simulation, reporting et tableaux de bord

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| I1 | Studio de simulation : génération, approbation, publication et jeu étudiant | PARTIELLE | `SimulationTest` (3 tests verts) ; pipeline fonctionnel en test, mais mise à jour/suppression/regénération absentes et fournisseur IA externe non vérifié en réel. | P1 |
| I2 | Historique d'activité admin/étudiant et statistiques associées | FONCTIONNELLE | `AdminDashboardTest`, `StudentDashboardTest` verts ; étape 23 du scénario. | P1 |
| I3 | Tableau de bord étudiant API, progression et évolution des scores | FONCTIONNELLE | `StudentDashboardTest` (15 tests verts) ; étapes 15 et 20 du scénario. | P1 |
| I4 | Écran d'analyse IA admin et gestion des erreurs/mocks | PARTIELLE | `aiAnalysisService` effectue un fallback mock silencieux sur certaines erreurs, y compris hors mode mock ; page et endpoints existent par ailleurs. | P1 |

### Module J — Interface, sécurité transverse et livraison

| ID | Fonctionnalité | Statut | Preuve / limite | Priorité |
|---|---|---|---|---|
| J1 | Routage React, guards de rôles et branchement sur l'API réelle | PARTIELLE | `AuthGuard`/`RoleGuard` présents et pages réelles nombreuses, mais fuites de mocks, pages mortes et écrans non reliés subsistent. | P0 |
| J2 | Pages admin critiques : chapitres, examens, statistiques, paramètres | DÉFAILLANTE | `AdminChaptersView`, `AdminExamsView`, `AdminStatisticsView`, `AdminSettingsView` affichent des données codées en dur et des boutons sans action ; `AdminNotificationsPage` n'est pas routée. | P0 |
| J3 | Nettoyage des mocks/données factices lorsque `VITE_USE_MOCK_DATA=false` | DÉFAILLANTE | `StudentDashboardService` étale encore le mock, `StudentGameService` code XP/niveau/salles en dur, `ChallengeQuestionService` est mock-only, `ChallengeValidationService` utilise des groupes/décisions mock, `NotificationPopover` factice. | P0 |
| J4 | Support frontend de tous les types de défis (texte libre, VRAI_FAUX, vidéo interactive, association) | DÉFAILLANTE | Soumission étudiant limitée à `selectedOptionIds` ; association bricolée via `jeu==='association'` ; `saveQuestions`/`saveHints` mock-only ; pas de rendu complet des défis non-QCM. | P0 |
| J5 | Build production, typage et lint | PARTIELLE | `npx tsc -b` : OK ; `npx oxlint` : 0 erreur, 103 avertissements ; build mode développement OK ; `npm run build` échoue volontairement car `VITE_API_URL` est en HTTP/localhost (HTTPS requis). | P1 |
| J6 | Tests frontend réels et CI | ABSENTE | Scripts `test:*` verts mais basés sur `MockAuthService`, adaptateur Axios contrôlé et fonctions pures ; aucun test navigateur/API réelle, pas de runner de tests frontend ni CI. | P1 |
| J7 | Sécurité transverse (throttling, upload SVG, autorisations, ownership) | PARTIELLE | Nombreux contrôles solides (Sanctum, rôles, ownership, en-têtes, CORS, rate limits) mais 5 routes de génération IA sans `throttle:ai-admin`, endpoints de tentatives/examens/positionnement sans throttle dédié, SVG accepté en ressource, 39/52 FormRequest avec `authorize()` à `true`. Détail dans `RAPPORT_SECURITE.md`. | P1 |
| J8 | Exécution réelle des triggers MySQL (conversation_ia, étoiles, etc.) | NON TESTÉE | Les tests PHPUnit utilisent SQLite `:memory:` ; aucun test MySQL réel n'a été exécuté pendant l'audit ; l'incohérence G4 est établie par lecture statique. | P1 |
| J9 | Parcours navigateur E2E réel (Apache/Vite/FastAPI) | NON TESTÉE | Services 80/5173/8010 fermés pendant l'audit ; tests frontend en mode mock uniquement ; scénario 23 étapes exécuté via PHPUnit HTTP simulé/SQLite. | P1 |
| J10 | Intégration Supabase hébergée (config push, migration Postgres, copie de données) | NON TESTÉE | Aucune écriture hébergée effectuée : `config push` et `migrer-supabase.ps1` en attente d'accord explicite ; dry-run local Postgres 17 validé, bucket privé `cours-pdf` déjà présent, base hébergée vide. | P1 |

## 4. Synthèse des preuves de tests

| Contrôle | Résultat | Interprétation |
|---|---|---|
| PHPUnit complet (SQLite `:memory:`) | **668 tests, 2347 assertions, 14 erreurs, 23 échecs** — 631 tests verts (94,5 %) | 7 suites en échec : positionnement (8 erreurs), multi-cours (6 erreurs), image de couverture (10 échecs), vidéo externe (7 échecs), streaming chatbot (2 échecs), types de tentatives (4 échecs). |
| Scénario isolé 23 étapes (fichier temporaire PHPUnit, SQLite, RAG/LLM simulés) | **22 PASS, 1 PARTIEL, 0 FAIL** | Étape 13 partielle : statut `BROUILLON` ignoré et persisté `PUBLIE`. Étape 5 : upload PDF OK mais pas d'indexation RAG car cours brouillon. |
| pytest RAG | **81 passed, 2 skipped, 0 failed** (124,12 s) | Le cœur du service RAG est couvert ; les tests live dépendant de Chroma/Ollama sont séparés ou conditionnels. |
| Audit RAG live isolé | health/upsert/search/chat/delete 200 ; auth invalide 401 ; `/v1/chat/stream` 404 | Confirme le fonctionnement réel Ollama + Chroma et l'absence de streaming. |
| Frontend | `tsc -b` OK ; `oxlint` 0 erreur/103 warnings ; build dev OK ; build production KO | Échec production dû à la configuration HTTP/localhost de `VITE_API_URL`, pas à une erreur TypeScript. |
| Supabase (lecture seule) | Projet lié, santé API/Auth/Storage OK, bucket privé `cours-pdf` présent, base vide | Aucune écriture hébergée ; migration et `config push` non exécutés. |

## 5. Conclusion de la matrice

- Le socle backend « chemin nominal » est solide : auth, cours/chapitres/leçons/ressources, parcours, QCM, examens QCM, chatbot RAG non-streaming et gamification passent leurs tests isolés.
- La complétion fonctionnelle réelle reste limitée à **40,5 %** de fonctionnalités qualifiées FONCTIONNELLES, avec **31,6 %** de fonctionnalités défaillantes ou absentes (hors non testées).
- Les écarts les plus critiques ne sont pas de simples finitions : ils concernent des contrats attendus par les tests et le produit (statut/publication du positionnement, multi-cours, image de couverture, vidéos externes, défis non-QCM, streaming, triggers MySQL du compagnon) et des écrans frontend qui affichent encore des données factices.
- Aucune correction n'a été appliquée pendant cet audit ; le plan ordonné est dans `PLAN_DE_DEVELOPPEMENT_V1.md`.
