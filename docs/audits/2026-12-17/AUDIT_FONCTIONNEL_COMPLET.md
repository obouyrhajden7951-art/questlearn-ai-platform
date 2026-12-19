# Audit fonctionnel complet — QuestLearn AI

**Date :** 17 décembre 2026  
**Projet :** QuestLearn AI (`C:\xampp\htdocs\projet_document`)  
**Type d'audit :** audit fonctionnel et technique complet, sans modification du code applicatif, sans écriture sur la base MySQL principale, sans écriture sur Supabase hébergé.  
**Références :** `docs/audits/2026-12-17/` (7 livrables).

---

## 1. Périmètre et méthode

### 1.1 Périmètre inspecté

- **Backend Laravel 13** : routes `routes/api.php`, contrôleurs Admin/Étudiant/Auth, services métier, modèles Eloquent, FormRequests, ressources JSON, migrations, seeders, commandes Artisan.
- **Service RAG FastAPI** : endpoints `/v1/health`, `/v1/chat`, `/v1/search`, `/v1/documents/*`, sécurité Bearer, client Ollama, client Chroma REST, configuration.
- **Frontend React 19 / Vite** : routes, guards, pages admin/étudiant, services API, services mock, états d'erreur, build et lint.
- **Tests et configuration** : PHPUnit, pytest, scripts de tests frontend, configuration IA/RAG, intégration Supabase (lecture seule), état des services locaux.
- **Documentation existante** : rapports antérieurs à la racine (utilisés uniquement comme contexte historique, jamais comme preuve à la place des tests du jour).

### 1.2 Méthode et garanties d'isolation

| Élément | Choix d'audit |
|---|---|
| Base de données des tests PHPUnit | SQLite `:memory:` via `phpunit.xml` ; aucune connexion à la base MySQL `questlearn_ai`. |
| Fournisseurs externes Laravel | `Http::fake` / mocks pour RAG, LLM et Cloudflare dans le scénario et les tests concernés. |
| RAG live | Conteneur Chroma temporaire `questlearn-chroma-audit` sur `127.0.0.1:8001`, FastAPI temporaire sur `127.0.0.1:8011`, collection `questlearn_audit_tmp`, Ollama existant sur `11434` (`llama3.2:3b`, `bge-m3`). Conteneur et serveur temporaires arrêtés/supprimés après audit. |
| MySQL principal | Non modifié ; sauvegarde existante non touchée. |
| Supabase hébergé | Lecture seule uniquement (projet lié, santé API/Auth/Storage, bucket existant) ; aucune écriture, aucun `config push`, aucune migration. |
| Code applicatif | Aucune correction, aucun nouveau composant, aucune migration, aucun commit/push. Seuls les 7 rapports de ce dossier ont été créés. |
| Secrets | Aucune valeur de `.env`, clé, jeton ou mot de passe affichée dans les rapports. |

### 1.3 Limites de l'environnement

- Les tests PHPUnit s'exécutent sur **SQLite**, qui n'exécute pas les triggers MySQL (`trg_before_insert_conversation_ia`, `trg_after_insert_utilisateur_etoiles`, etc.). Les écarts de schéma/triggers sont donc établis par inspection statique et doivent être revalidés sur MySQL isolé.
- Les services Apache (80), Vite (5173) et FastAPI d'origine (8010) étaient **fermés** pendant l'audit. Le parcours navigateur réel et les tests frontend contre l'API réelle sont donc **NON TESTÉS** ; les tests frontend existants sont des tests mock/offline.
- Les fournisseurs IA Cloudflare/xAI n'ont pas été vérifiés en conditions réelles ; les tests Laravel correspondants utilisent des réponses HTTP simulées. Le RAG local Ollama/Chroma a, lui, été testé en réel sur une instance temporaire isolée.
- Les tests d'intégration live Supabase (migration Postgres, copie de données, `config push`) restent **NON TESTÉS** et bloqués par l'absence d'accord explicite de l'utilisateur pour les écritures hébergées.

---

## 2. Résumé exécutif

### 2.1 Verdict général

Le **cœur backend nominal** fonctionne de manière démontrée : authentification Sanctum, rôles, gestion des étudiants/groupes, cours/chapitres/leçons/ressources, parcours, salles, QCM, tentatives, examens QCM avec correction et publication, chatbot RAG non-streaming, gamification et tableaux de bord API passent leurs tests isolés. Le scénario admin/étudiant en 23 étapes se déroule sans échec bloquant dans l'environnement SQLite + fournisseurs simulés : **22 étapes PASS, 1 étape PARTIELLE, 0 étape FAIL**.

En revanche, la plateforme n'est **pas prête pour un pilote réel sans corrections** :

1. **7 suites de tests échouent** sur des contrats fonctionnels attendus : statut/publication du positionnement, multi-cours, image de couverture, vidéos externes, streaming chatbot, types de défis non-QCM.
2. **Le frontend conserve des données factices et des écrans morts** même lorsque le mode mock est désactivé, ce qui peut induire administrateurs et étudiants en erreur.
3. **Des incohérences de schéma/triggers MySQL** empêchent le compagnon IA ou le chatbot de fonctionner de manière fiable en base réelle dans certains cas.
4. **Le positionnement n'est pas un prérequis effectif** : l'exception dédiée existe mais n'est jamais levée ; aucun service ne bloque le parcours, les tentatives ou les examens tant que le test n'est pas passé.
5. **Le build de production frontend échoue** sur la configuration actuelle (`VITE_API_URL` en HTTP/localhost) et les tests frontend ne prouvent pas l'intégration réelle.

### 2.2 Chiffres clés

| Indicateur | Résultat | Commentaire |
|---|---|---|
| Tests PHPUnit | **668 tests, 2347 assertions, 14 erreurs, 23 échecs** | 631 tests verts, soit **94,5 % de tests verts** ; 37 tests non verts dans 7 suites. |
| Scénario 23 étapes isolé | **22 PASS, 1 PARTIEL, 0 FAIL** | Étape 13 : statut brouillon ignoré. Étape 5 : indexation RAG différée car cours brouillon. |
| Tests Python RAG | **81 passed, 2 skipped, 0 failed** en 124,12 s | Tests live Chroma/Ollama séparés ; audit live dédié réalisé en plus. |
| Audit RAG live isolé | health/upsert/search/chat/delete **200**, auth invalide **401**, `/v1/chat/stream` **404** | Fonctionnement réel Ollama + Chroma confirmé ; streaming absent. |
| Frontend TypeScript | `npx tsc -b` **OK** | Typage non strict (`tsconfig`), donc OK ne garantit pas l'absence de bugs runtime. |
| Frontend lint | `npx oxlint` **0 erreur, 103 avertissements** | Avertissements à traiter avant V1. |
| Frontend build production | **ÉCHEC** | `Production VITE_API_URL must use HTTPS and cannot point to localhost.` |
| Frontend build développement | **OK** | Bundle JS principal 1 861,73 kB, avertissement de taille de chunk. |
| Tests frontend | Scripts verts | Basés sur mocks/adaptateur contrôlé/fonctions pures ; **aucune preuve API réelle**. |
| **Complétion fonctionnelle** | **32/79 fonctionnalités soit 40,5 %** | 19 partielles (24,1 %), 12 défaillantes (15,2 %), 3 non testées (3,8 %), 13 absentes (16,5 %). |

> **Ne pas confondre :** 94,5 % de tests verts ≠ 40,5 % de fonctionnalités pleinement fonctionnelles. Les tests verts incluent de nombreux tests unitaires/feature ciblés ; la matrice fonctionnelle inclut les parcours frontend, les intégrations réelles et les fonctionnalités absentes.

### 2.3 Top 5 des problèmes les plus critiques

1. **Positionnement non maîtrisé de bout en bout** : statut `BROUILLON/PUBLIE` absent du modèle/contrôleur (8 erreurs de tests), statut `BROUILLON` ignoré lors de la création (persisté `PUBLIE` en étape 13), et **aucun gating** avant parcours/examens. Impact : un test non publié est visible/soumissible et le parcours annoncé comme conditionné ne l'est pas.
2. **Types de défis IA non-QCM inexploitables** : `TentativeService` est QCM-only (4 échecs de `TentativeTypesTest`), `Defi::TYPE_OUVERT` n'existe pas (erreur fatale de génération), ENIGME/LIAISON/VIDEO_INTERACTIVE retournent 422. Impact : 4 à 5 types annoncés ne sont pas jouables/corrigibles.
3. **Frontend non fiable pour un pilote** : pages admin critiques (`AdminChaptersView`, `AdminExamsView`, `AdminStatisticsView`, `AdminSettingsView`) codées en dur, boutons morts, `AdminNotificationsPage` non routée, fuites de mocks dans les services étudiant/admin même en mode API, fallback mock silencieux de l'analyse IA, build production en échec. Impact : données et actions affichées ne reflètent pas toujours le backend.
4. **Contrats API en échec et éléments attendus absents** : image de couverture (10 échecs, routes 404), vidéos externes (7 échecs), multi-cours/catalogue (6 erreurs), streaming chatbot (2 échecs + 404 live). Impact : fonctionnalités documentées/testées non livrées.
5. **Incohérences schéma/triggers MySQL et sécurité transverse** : compagnon IA envoie `idChapitre` pour `COMPAGNON_JEU` alors que le trigger MySQL l'interdit ; chatbot accepte `idChapitre=null` alors que le trigger l'exige ; 5 routes de génération IA sans throttle ; SVG accepté en ressource ; 39/52 FormRequest avec `authorize()` à `true`. Impact : erreurs en base réelle, surface d'abus/coût IA et défense en profondeur insuffisante.

---

## 3. Analyse détaillée par module (A–J)

### Module A — Authentification, comptes et sessions

**Ce qui fonctionne**
- Inscription étudiant, connexion, déconnexion, `/auth/me` et `/utilisateur/me` : `RegisterTest`, `LoginTest`, `LogoutTest`, `MeTest` verts ; scénario étapes 1 et 14.
- Contrôles d'accès : `auth:sanctum`, `active`, `role:ADMIN`/`role:ETUDIANT` ; expiration/révocation de jeton et compte désactivé testés (`RoleAccessTest`, `EtudiantEspaceTest`, `SecurityV1Test`).
- Reset mot de passe backend : `AuthController::forgotPassword`/`resetPassword` utilisent `Password::sendResetLink`/`Password::reset`, lien frontend configuré, tokens révoqués après reset (`SecurityV1Test`).
- Profil étudiant en lecture (`GET /api/etudiant/profil`) : `EtudiantEspaceTest` vert.

**Limites et manques**
- **Google OAuth** : tests verts avec HTTP simulé, mais URIs de redirection non enregistrées et rotation du secret client en attente ; flux réel non exploitable en production.
- **Absent** : modification de profil, changement de mot de passe, avatar, suppression de compte, vérification d'email, gestion des comptes admin (création/réinitialisation/suppression) côté API.
- Transport email réel du reset mot de passe non vérifié (seuls `Notification::fake` et le flux applicatif sont testés).

### Module B — Administration des étudiants et groupes

**Ce qui fonctionne**
- Étudiants : création avec mot de passe hashé et rôle ETUDIANT, liste/recherche/pagination, détail, modification sans changement de rôle, activation/désactivation, filtre par groupe (`AdminEtudiantTest`, 11 verts) ; étape 10 du scénario.
- Groupes : création avec cohérence cours/parcours, modification, affectation/retrait/changement avec historique et unicité d'appartenance active (`AdminGroupeTest`, 10 verts) ; étapes 9 et 11 (`statutAppartenanceGroupe=ACTIF`).
- Dashboard/statistiques admin API : global, groupes, étudiants, défis, historique d'activité (`AdminDashboardTest`, 15 verts) ; étape 23.
- Feedback et commentaires : routes et tests `UserFeedbackTest`, `CommentairesTest` verts.

**Limites et manques**
- **Multi-cours** : `GroupeMultiCoursCatalogueTest` échoue sur 6 tests (6 erreurs) : `App\Models\Groupe::coursAssocies()` absent, route `/api/etudiant/cours/catalogue` absente, pivot `groupe_cours` non exploité par les services d'accès/RAG, flux d'activation après affectation non conforme. Une migration pivot existe mais reste du code mort.
- **Suppression d'étudiant** et **reset mot de passe admin** absents.
- **Notifications admin** : page `AdminNotificationsPage` présente mais non déclarée dans `AppRoutes.tsx` (le lien sidebar `/admin/notifications` mène à une route inexistante) ; `NotificationPopover` utilise des données factices ; la route `POST /api/admin/students/{id}/challenges/{challengeId}/decision` appelle `storeDecision` qui attend `idNotification`, incohérence de contrat.
- **Écrans admin** : `AdminDashboardPage` mélange API et `MOCK_USERS_LIST` pour le compteur/liste d'étudiants ; `AdminStatisticsView` est entièrement codée en dur ; `AdminSettingsView` simule l'enregistrement en état local sans API. Les caches dashboard (180–300 s) ne sont pas invalidés après mutations.

### Module C — Contenu pédagogique

**Ce qui fonctionne**
- Cours : création avec créateur automatique, liste/recherche, détail, modification, publication/archivage (`AdminCoursTest`, 6 verts) ; étapes 2 (`BROUILLON`) et 12 (`PUBLIE`).
- Chapitres et objectifs : CRUD et contraintes d'ordre (`AdminChapitreTest`, `AdminObjectifTest`) ; étape 3.
- Leçons : CRUD (`AdminLeconTest`) ; étape 4.
- Ressources : upload PDF/image/vidéo, validation type/taille, téléchargement admin, suppression avec préservation des fichiers partagés et blocage si ressource analysée (`AdminRessourceTest`, 8 verts) ; étapes 5 et 16.
- Accès étudiant : cours publié du groupe actif, chapitre, leçon, téléchargement authentifié avec contrôle d'appartenance (`EtudiantCoursAccessTest`, 5 verts) ; étape 16 : tous les appels HTTP 200.

**Limites et dysfonctionnements**
- **Image de couverture** : 10 échecs dans `AdminCoursImageCouvertureTest` ; `ImageCouvertureController` existe mais les routes `/api/admin/cours/{id}/image-couverture` (upload/delete) et `/api/cours/{id}/image-couverture` (lecture privée) ne sont pas enregistrées → 404. Les tests attendent stockage privé, validation image sans SVG, remplacement avec suppression de l'ancien fichier, et contrôle d'accès groupe/brouillon.
- **Vidéos externes** : 7 échecs dans `ExternalVideoRessourceTest` ; les requêtes exigent un fichier (`Store/UpdateRessourceRequest`), `urlExterne` n'est pas normalisée/stockée et la migration ajoute seulement la colonne. Les tests attendent normalisation YouTube/Vimeo sans fichier, refus HTTP/domaines non autorisés, refus fichier+URL simultanés, non-téléchargeabilité et mise à jour fichier→URL.
- **Indexation RAG** : `RagAutoIndexingService` ignore les cours non publiés et les cours sans groupe actif cohérent ; aucune réindexation automatique au moment de la publication n'a été trouvée. Étape 5 : upload brouillon → aucun appel RAG. La commande `questlearn:rag-index --course=...` existe pour une synchronisation ciblée.
- **Génération IA** : les tests de génération de chapitres/leçons/positionnement/défis passent avec réponses HTTP simulées, mais les fournisseurs Cloudflare/LLM réels ne sont pas vérifiés ; absence de fallback ; 5 routes de génération n'ont pas `throttle:ai-admin` (`generate-chapters-from-pdf`, `generate-lesson`, `generate-lessons-from-pdf`, `generate-content`, `generate-questions`).
- **Nettoyage** : suppression d'un chapitre pouvant laisser des ressources attachées au chapitre (non rattachées à une leçon) orphelines.
- **Sécurité upload** : SVG accepté dans les types image des ressources (`mimes:jpg,jpeg,png,webp,gif,svg`), à restreindre ou servir avec précaution.

### Module D — Test de positionnement

**Ce qui fonctionne**
- Admin : création/liste/détail/modification/suppression de test (refus si résultats existants), ajout de questions/options (`AdminPositionnementTest`, 6 verts) ; étape 13 : création test + question HTTP 201.
- Étudiant : consultation du test du groupe actif sans exposer les bonnes réponses, soumission QCM corrigée côté serveur, calcul du niveau (seuils 39/69), anti-doublon, isolation groupe/autres étudiants, transaction rollback (`StudentPositionnementTest`, 8 verts) ; étape 14 : submit 201, niveau `AVANCE`, résultat privé.

**Dysfonctionnements**
- **Statut brouillon/publié** : `TestPositionnement` ne déclare pas `STATUT_BROUILLON`/`STATUT_PUBLIE` et n'a pas `statutTestPositionnement` dans `$fillable` ; `AdminPositionnementController`/requêtes ne persistent pas ce statut ; `StudentPositionnementController` ne filtre pas les tests brouillons. Conséquences : `AdminPositionnementDiagnosticTest` (6 erreurs), `StudentPositionnementPublicationTest` (2 erreurs), et étape 13 du scénario : statut demandé `BROUILLON` mais persisté `PUBLIE`.
- **Diagnostic admin** : validation/commentaire/révision en échec avec les 6 erreurs ci-dessus ; la fonctionnalité ne peut pas être considérée livrée.
- **Gating absent** : `PositionnementRequiredException` n'est jamais utilisée ; aucun contrôle dans l'accès cours, la progression, les tentatives ou les examens. Le discours « positionnement obligatoire » de certains tests/doc n'est pas implémenté.
- **Questions TEXTE/AUTRE** : non corrigées (`estCorrecteReponseTest = null`), pas de barème/critère exploitable.
- **Génération IA** : brouillon QCM non persisté, pas de fallback en cas d'échec IA.

### Module E — Parcours étudiant, escape game et défis

**Ce qui fonctionne**
- Parcours/étapes/salles : `AdminParcoursTest`, `AdminEtapeParcoursTest`, `AdminSalleTest` verts ; étapes 6–8.
- Personnages IA : CRUD admin et choix définitif unique par étudiant (`AdminPersonnageIATest`, `EtudiantJeuTest`) ; étape 17 : création personnage + choix 201.
- Progression : initialisation de la première salle `DEBLOQUEE`, autres `VERROUILLEE`, salle terminée quand tous les défis validés sont réussis, déblocage de l'étape suivante, fin de parcours et badges (`EtudiantJeuTest`, `ParcoursSalleCompletE2ETest`) ; étape 19–20.
- Consultation défis/indices : masquage des bonnes options et de la configuration sensible, accès limité au parcours/groupe (`EtudiantDefiTest`, 6 verts).
- Tentatives QCM : démarrage/reprise, enregistrement réponse limité au propriétaire et à la salle autorisée, calcul serveur du score/barème 10-5-2, soumission unique, anti-rejeu après réussite, règle des 3 échecs (`TentativeService`, `DefiCorrectionService`, `TentativeCorrectionTest`, `GamificationProgressionTest`) ; étape 19 : `REUSSIE`, score 10.
- Validation/refus admin, retrait/restauration/suppression protégée des défis : `AdminDefiTest`, `DefiRetraitTest`, `AdminQuestionIndiceTest`.

**Dysfonctionnements**
- **Types non-QCM** :
  - `ENIGME` : généré avec questions QCM, mais `TentativeService` refuse le démarrage (QCM-only) → test `TentativeTypesTest` 422 au lieu de 200.
  - `OUVERTE` : `SalleDefiGenerationService` référence `Defi::TYPE_OUVERT` inexistant (erreur fatale PHP) ; aucune correction IA de défi ouvert ; test en échec.
  - `LIAISON/ASSOCIATION` : paires générées/exposées mais non jouables/corrigées (`TentativeService`, `DefiCorrectionService`) ; test en échec.
  - `VIDEO_INTERACTIVE` : configuration URL/questions générée mais non démarrable via le flux QCM-only.
  - `VRAI_FAUX` : mappé QCM avec format, jouable comme QCM standard mais libellés non vérifiés et collision d'unicité avec QCM.
- **Adaptation de difficulté** : `DifficultyTrackingService` est consulté en lecture (endpoints difficultés/maîtrise) mais n'alimente pas la génération de défis ; la difficulté dépend de l'ordre de salle ou de l'admin.
- **TEST_FINAL** : `ProgressionService` exige exactement 5 niveaux terminés, rigide pour un parcours de taille différente.
- **Explication/feedback** : absent des questions/réponses de défi.
- **Indices** : `HintService` comparaison stricte `in_array` sans cast `(int)` à un endroit (risque de refus/acceptation selon type), et `EtudiantDefiResource` pourrait exposer `contenuIndice` si la relation est chargée sans contrôle (non chargée dans le flux actuel, fragile).

### Module F — Examens finaux

**Ce qui fonctionne**
- Admin : création/modification examen, ajout/suppression questions, publication/désactivation (`AdminExamController`, `AdminExamTest` 9 verts) ; étape 22.
- Étudiant : liste des examens publiés du groupe/cours, démarrage, soumission QCM avec contrôle durée/expiration, rejet des questions/options étrangères et doublons, correction QCM automatique, note masquée avant publication (`StudentExamTest`, 13 verts) ; étapes 22–23.
- Correction : workflow humain validation puis publication (`AdminExamTest`, `ExamPublicationService`) ; étape 23 : consultation soumission, correction, validation, publication note, résultat étudiant 200.
- Types `QCM/TEXTE/CODE/AUTRE` déclarés côté requête/modèle, correction IA prévue pour les questions ouvertes.

**Limites**
- Workflow de correction IA testé avec fournisseur simulé ; appel IA réel non vérifié.
- **Absent** : suppression d'examen, regénération, contrôle de prérequis parcours/positionnement avant passage.
- Correction non-QCM de bout en bout partielle/non validée réellement.
- Écran admin `/admin/exams` (`AdminExamsView`) est une maquette statique avec examens fictifs et bouton « Consulter les copies » sans action, alors que l'API existe.

### Module G — IA pédagogique, RAG et outils IA

**Ce qui fonctionne**
- **Chatbot cours non-streaming** : routes start/index/show/messages/close ; vérification accès chapitre/cours/groupe ; appel FastAPI avec sources autorisées ; validation fail-closed des sources retournées ; persistance messages ; historique privé (`AIChatbotCompanionTest`, `ChatbotRagIntegrationTest`, `StudentAccessSecurityTest`) ; étape 21 : conversation 201 + message 200 + 1 source.
- **FastAPI RAG** : health, chat, search, upsert/delete documents, auth Bearer avec comparaison constant-time ; 81 tests pytest verts ; audit live isolé réussi (health/upsert idempotent/search/chat/delete 200, score 0.7621, isolation groupe/cours/chapitre, auth invalide 401).
- **Compagnon IA** : personnage obligatoire, salle accessible, propriétaire/type de conversation, persistance des messages avec IA simulée (`AIChatbotCompanionTest`, étape 21).
- **Analyse IA admin/agent** : endpoints et tests avec HTTP/Cloudflare simulé (`AIAnalysisTest`, `AgentApiTest`, `AgentOrchestratorTest`, `SearchCourseContentToolTest`) ; recherche d'agent limitée au cours/groupe autorisés.

**Dysfonctionnements et risques**
- **Streaming totalement absent** : côté FastAPI `/v1/chat/stream` → 404 (audit live), côté Laravel routes streaming absentes → `ChatbotStreamingTest` 2 échecs, côté React aucun `EventSource`/`AbortController` ; le chatbot bloque jusqu'à 180 s sans arrêt possible.
- **Compagnon IA** :
  - aucune route de clôture (`close`) ;
  - contexte de mission de salle jamais injecté dans le prompt (`PedagogicalContextService` appelé sans `idSalle`) ;
  - règle « ne pas donner la solution finale » uniquement dans le prompt système, sans garde-fou de sortie ;
  - appel IA effectué à l'intérieur d'une transaction DB ;
  - rôles d'historique bruts (`ETUDIANT`/`IA`) au lieu d'un format chat ;
  - **incohérence trigger MySQL** : `CompanionService` met `idChapitre` pour `COMPAGNON_JEU` quand `idSalle` est fourni, alors que `trg_before_insert_conversation_ia` impose `idChapitre IS NULL` pour ce type ; le chatbot accepte `idChapitre=null` alors que le trigger impose `NOT NULL`. Les tests SQLite ne voient pas ces triggers ; en MySQL réel, la création de conversation compagnon avec salle peut échouer.
- **RAG / configuration** :
  - un seul collection Chroma avec filtres métadonnées ; revalidation stricte côté Laravel, mais Chroma lui-même n'a pas d'authentification (actuellement exposé sur loopback uniquement) ;
  - `CloudflareEmbeddingClient` orphelin/non branché ;
  - incohérences de configuration IA : `.env.example` `AI_PROVIDER=cloudflare` + `AI_MODEL=gemini-3.5-flash` + `AI_BASE_URL` Google ; `config/services.php` défaut `gemini` ; `SalleDefiGenerationService` ignore `AI_PROVIDER` et exige la config agent Cloudflare ; timeouts et seuils par défaut différents entre `.env`, config Laravel et RAG ;
  - `chat.py` : le garde-fou 403 « au moins un cours autorisé » est inatteignable car le schéma Pydantic impose `min_length=1` et renvoie 422 avant la route ;
  - un verrou `asyncio.Lock` global sérialise les appels Ollama ; embeddings Cloudflare non utilisés ;
  - sources/historique pas totalement exposés au frontend.
- **Frontend analyse IA** : `aiAnalysisService` retombe silencieusement sur `mockAIAnalysisService` sur certaines erreurs même lorsque le mode mock est désactivé ; `SecurityV1Test` couvre le backend mais pas ce fallback frontend.
- **Cloudflare/xAI réels** non vérifiés ; seul Ollama local/Chroma a été testé en live.

### Module H — Gamification

**Ce qui fonctionne**
- Étoiles : dotation initiale 5 idempotente, solde jamais négatif, débit indice/échec, gain selon différence avec meilleur score (`StarService`, `GamificationProgressionTest`).
- XP : règles actives uniquement, montants serveur, idempotence, attribution réussite/bonus/salle/parcours, historique paginé (`XPService`, `XPEventIntegrationTest`, `GamificationApiTest`).
- Badges : 7 codes, calcul serveur non bloquant, vérification après événements (`BadgeService`, `BadgeEventIntegrationTest`).
- API étudiant/admin : XP, historique, badges, statistiques (`GamificationApiTest` 11 verts) ; étape 20 : endpoints étoiles/XP/historique 200.

**Manques**
- **Aucun seeder** de règles XP ni de badges : sur une base neuve, les tables sont vides, l'XP n'est pas attribué et les badges ne sont pas disponibles.
- **Classement/leaderboard** absent.
- **Double récompense/double XP** absent.
- La règle des triggers MySQL d'attribution automatique des 5 étoiles n'est pas exercée par SQLite ; `StarService` compense par initialisation paresseuse, mais le comportement réel MySQL n'a pas été testé pendant cet audit.

### Module I — Simulation, reporting et tableaux de bord

**Ce qui fonctionne**
- Pipeline de simulation : génération, approbation, publication, jeu étudiant (`SimulationTest` 3 verts) ; routes admin et étudiant présentes.
- Historique d'activité et statistiques admin/étudiant : `AdminDashboardTest`, `StudentDashboardTest` ; étapes 15, 20, 23.
- Dashboard étudiant : progression, étoiles, évolution des scores, historique paginé/filtrable (`StudentDashboardTest` 15 verts).

**Limites**
- Studio de simulation : pas de mise à jour/suppression/regénération ; fournisseur IA externe non vérifié en réel.
- Écrans admin de statistiques/dashboard non fiables (voir B9) ; page d'analyse IA frontend avec fallback mock silencieux.

### Module J — Interface, sécurité transverse et livraison

**Frontend — points vérifiés**
- `npx tsc -b` OK ; `npx oxlint` 0 erreur / 103 avertissements.
- `npx vite build --mode development` OK (bundle principal 1 861,73 kB, alerte chunk > 500 kB).
- `npm run build` échoue sur le contrôle de configuration : `Error: Production VITE_API_URL must use HTTPS and cannot point to localhost.`
- Tests `npm run test:*` verts mais **mock-only/offline** : `MockAuthService`, adaptateur Axios contrôlé, services mock, fonctions pures. Ils ne prouvent pas le fonctionnement contre Laravel/FastAPI.

**Frontend — écarts majeurs**
- `VITE_USE_MOCK_DATA` est `true` par défaut dans `.env.example` et le mode mock est activé en dev sauf valeur exactement `'false'` ; plusieurs services ignorent ou contournent ce drapeau :
  - `StudentDashboardService` étale encore le mock dashboard ;
  - `StudentGameService` code XP/niveau et salles/accès/compagnon mock ; `GameRoomPage` code en dur 5 salles ;
  - `aiAnalysisService` retombe silencieusement sur le mock ;
  - `ChallengeQuestionService.saveQuestions/saveHints` mock-only ; `ChallengeValidationService` utilise groupes/décisions mock ;
  - `NotificationPopover` factice.
- Pages routées mais mortes/factices : `AdminChaptersView`, `AdminExamsView`, `AdminStatisticsView`, `AdminSettingsView`.
- `AdminNotificationsPage` existe et appelle les bons endpoints mais n'est pas routée ; `AdminNotificationsPage` absente de `AppRoutes.tsx` alors que la sidebar pointe `/admin/notifications`.
- Pas de liens/parcours complets vers défis/positionnement étudiant selon l'audit frontend ; vues legacy mortes.
- Rendu des défis non-QCM incomplet (texte libre, VRAI_FAUX, vidéo interactive, association) ; soumission étudiant n'envoie que `selectedOptionIds`.
- Chatbot non-streaming bloquant jusqu'à 180 s, sans bouton stop/annulation.
- Erreurs silencieusement avalées dans profil/missions/résultats/accès leçons ; thème initialisé en sombre par défaut ; incohérences d'encodage (mojibake) dans fichiers legacy.
- Pas de runner de tests frontend réel ni CI ; `tsconfig` non strict.

**Sécurité transverse (résumé ; détail dans `RAPPORT_SECURITE.md`)**
- Points forts : Sanctum + rôles + compte actif, révocation/expiration, CORS allowlist, en-têtes de sécurité, rate limits auth/chat IA/admin/upload/feedback, ownership tentatives/positionnement/examens/gamification, RAG fail-closed, stockage privé, gardes production seeders/mocks IA.
- Écarts : 5 routes IA sans throttle admin ; pas de throttle sur start/réponses/soumission tentatives, soumission positionnement, start/submit examen ; SVG autorisé ; 39/52 FormRequest `authorize(): true` ; mot de passe/email policies à harmoniser ; Chroma sans auth ; compagnon règle anti-solution prompt-only ; Google OAuth/secret en attente.

---

## 4. Simulation complète admin/étudiant en 23 étapes

### 4.1 Conditions d'exécution

- Test PHPUnit temporaire hors dépôt : `%TEMP%\opencode\ScenarioAuditTest.php`.
- Base **SQLite `:memory:`**, stockage `Storage::fake('local')`.
- RAG et IA simulés par `Http::fake` et mock `AIServiceInterface` ; la logique Laravel (routes, middlewares, validation, services, modèles, Sanctum, transactions SQLite) est réelle.
- Résultat sauvegardé : `%TEMP%\opencode\scenario_audit_result.json` ; sortie PHPUnit : `OK (1 test, 1 assertion)` ; journal des étapes : `%TEMP%\opencode\scenario_steps.txt`.
- Ce scénario **ne remplace pas** un E2E navigateur + MySQL + FastAPI réel : il prouve le chemin nominal API/logique métier dans les conditions isolées décrites, avec les limites signalées.

### 4.2 Résultats étape par étape

| # | Étape | Statut | Preuve observée |
|---:|---|---|---|
| 1 | Connexion administrateur | PASS | Login 200, `/api/auth/me` rôle `ADMIN`. |
| 2 | Création du cours (brouillon) | PASS | HTTP 201, `idCours=1`, statut `BROUILLON`. |
| 3 | Création du chapitre | PASS | HTTP 201, `idChapitre=1`. |
| 4 | Création de la leçon | PASS | HTTP 201, `idLecon=1`. |
| 5 | Upload PDF sur la leçon + indexation RAG | PASS* | HTTP 201, `idRessource=1`, **appel indexation RAG = non** : attendu car cours encore `BROUILLON` ; l'indexation différée n'est pas déclenchée automatiquement à la publication. |
| 6 | Création du parcours pédagogique | PASS | HTTP 201, `idParcours=1`. |
| 7 | Création de la salle de jeu | PASS | HTTP 201, `idSalle=1`. |
| 8 | Ajout de la salle au parcours (étape) | PASS | HTTP 201, `idEtape=1`. |
| 9 | Création du groupe (cours + parcours) | PASS | HTTP 201, `idGroupe=1`. |
| 10 | Création du compte étudiant par l'admin | PASS | HTTP 201, `idUtilisateur=2`. |
| 11 | Affectation de l'étudiant au groupe | PASS | HTTP 201, `statutAppartenanceGroupe=ACTIF`. |
| 12 | Publication du cours | PASS | HTTP 200, statut `PUBLIE` (aucun appel RAG déclenché par cette publication). |
| 13 | Création du test de positionnement + question (statut brouillon demandé) | **PARTIEL** | HTTP 201, `idTest=1`, question=1, **statut persisté `PUBLIE`** alors que `BROUILLON` était demandé : statut ignoré/écrasé, publication non maîtrisée. |
| 14 | Connexion étudiant et consultation/soumission du positionnement | PASS | Login étudiant OK, test accessible, submit 201, niveau `AVANCE`, `idRésultat=1`. |
| 15 | Tableau de bord étudiant | PASS | HTTP 200. |
| 16 | Accès cours/chapitre/leçon + téléchargement ressource | PASS | Cours liste/détail, chapitre, leçon et téléchargement PDF tous HTTP 200. |
| 17 | Parcours de jeu, personnage IA et choix | PASS | `mon-parcours` 200, personnage créé `id=1`, choix 201, `idChoix=1`. |
| 18 | Création défi QCM + question + indice + validation admin | PASS | Défi `id=1`, question=1, indice=1, validé. |
| 19 | Tentative étudiant : démarrage, indice, réponse, soumission | PASS | Start 200, indice 200, réponse 201, submit 200, statut `REUSSIE`, score 10. |
| 20 | Étoiles, XP, progression et résultats étudiant | PASS | Étoiles solde=9, endpoints XP/historique/progression/dashboard/score-evolution 200. |
| 21 | Chatbot RAG cours + compagnon IA | PASS | Chatbot cours 201+200 (sources=1), compagnon 201+200, réponse IA simulée. |
| 22 | Examen final : création, question, publication, passage étudiant | PASS | Examen `id=1` créé/publié, start 200, submit 200, soumission=1. |
| 23 | Correction admin, publication note, résultat étudiant et statistiques admin | PASS | Soumission consultée/corrigée/validée, note publiée, résultat étudiant 200, dashboard/stats/tentatives/résultats positionnement 200. |

\* Étape 5 : le statut `PASS` valide l'upload et le contrôle de flux ; il ne signifie pas que l'indexation RAG a été exécutée. Voir C8/G5 et le rapport RAG.

### 4.3 Enseignements du scénario

- Le chemin nominal complet **admin → contenu → groupe/étudiant → publication → positionnement → cours → parcours → QCM → gamification → chatbot → examen → correction/publication** fonctionne en logique applicative isolée.
- Le scénario met directement en évidence **un défaut fonctionnel réel** : le statut `BROUILLON` du test de positionnement est ignoré (étape 13), ce qui contredit le contrat de publication et les tests dédiés.
- Il confirme aussi que **l'indexation RAG n'est pas automatique** dans le flux brouillon → publication : l'admin doit lancer une indexation ciblée (`questlearn:rag-index`) ou un upload après publication.
- Les étapes 21–23 utilisent des fournisseurs simulés : elles ne prouvent pas les appels Cloudflare/xAI réels, ni l'exécution des triggers MySQL, ni le rendu navigateur.

---

## 5. Synthèse des écarts par criticité

### P0 — Bloquant pour un pilote fiable

1. Statut/publication du test de positionnement et gating obligatoire (8 erreurs de tests + étape 13 partielle).
2. Multi-cours groupe/catalogue/activation (6 erreurs).
3. Image de couverture cours (10 échecs, routes 404).
4. Vidéos externes `urlExterne` (7 échecs).
5. Types de défis ENIGME/OUVERTE/LIAISON/VIDEO_INTERACTIVE (4 échecs + erreur fatale `TYPE_OUVERT`).
6. Streaming chatbot (2 échecs + 404 live) et absence d'annulation côté client.
7. Incohérence triggers MySQL `conversation_ia` (compagnon/chatbot).
8. Frontend : pages admin factices, mocks résiduels en mode API, fallback mock silencieux, build production KO.
9. Tests/contrôles manquants sur MySQL réel, navigateur réel et fournisseurs externes.

### P1 — Important avant V1

- Seeders règles XP/badges ; classement/double récompense à décider (scope) ; explications/feedback ; adaptation difficulté ; déblocage TEST_FINAL générique.
- Endpoints admin manquants : suppression étudiant/groupe/cours/examen, reset mot de passe admin, settings plateforme.
- Profil : modification, mot de passe, avatar, suppression compte ; vérification email.
- Compagnon : clôture, contexte salle réel, rôles d'historique, hors transaction, garde-fou anti-solution.
- Throttling des routes IA et tentatives/examens/positionnement ; SVG ; durcissement FormRequests ; harmonisation config IA.
- Nettoyage ressources chapitre ; indexation RAG après publication ; notifications admin routées et contrat décision corrigé.
- Tests frontend réels/CI + E2E navigateur ; nettoyage pages mortes et mojibake.

### P2 — Qualité / finitions

- Alias `/student` complet, dépréciation legacy, documentation obsolète (streaming/statuts), niveaux de log/observabilité, accessibilité, taille du bundle, `tsconfig` strict, harmonisation encodage.

---

## 6. Conclusion

QuestLearn AI dispose d'un **socle métier riche et majoritairement opérationnel côté API nominal** : le scénario 23 étapes et 631 tests PHPUnit verts le démontrent. Mais l'écart entre **94,5 % de tests verts** et **40,5 % de fonctionnalités pleinement fonctionnelles** traduit des contrats produit non tenus, des intégrations externes non prouvées, des triggers MySQL non couverts et un frontend encore partiellement factice.

**Recommandation d'audit :** ne pas lancer de pilote réel en l'état. Traiter d'abord les P0 listés ci-dessus, rétablir une suite de tests 100 % verte, exécuter un E2E navigateur + MySQL réel + FastAPI/Ollama réel, puis seulement envisager la migration Supabase hébergée après accord explicite et sauvegarde vérifiée. Aucune correction n'a été apportée pendant cet audit.
