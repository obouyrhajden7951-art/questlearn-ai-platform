# Fonctionnalités manquantes et défaillantes — QuestLearn AI

**Date :** 17 décembre 2026  
**Objet :** recenser et prioriser les fonctionnalités absentes, partielles ou défaillantes identifiées lors de l'audit fonctionnel et technique du 17 décembre 2026.  
**Références :** `MATRICE_FONCTIONNALITES.md` (statuts et preuves), `AUDIT_FONCTIONNEL_COMPLET.md` (analyse par module), `RAPPORT_TESTS_API.md`, `RAPPORT_TESTS_IA_RAG.md`, `RAPPORT_SECURITE.md`.  
**Mode :** audit en lecture seule ; aucune fonctionnalité n'a été modifiée ou ajoutée pendant cet audit.

---

## 1. Rappel méthodologique

### 1.1 Distinction entre manquant et défaillant

| Catégorie | Définition | Traitement prioritaire |
|---|---|---|
| **ABSENTE** | Aucune implémentation exploitable (route, contrôleur, service, écran ou logique) n'existe. | À concevoir et développer. |
| **DÉFAILLANTE** | L'implémentation existe mais échoue concrètement : test rouge, route non branchée (404), erreur fatale, incohérence de schéma/trigger, donnée factice affichée comme réelle. | À corriger avant pilote, car le contrat est déjà défini ou annoncé. |
| **PARTIELLE** | Le socle existe et une partie fonctionne, mais un sous-flux important manque ou reste mocké/dépendant d'un fournisseur non vérifié. | À compléter selon la priorité. |
| **NON TESTÉE** | Le code existe ou l'intégration est préparée, mais la validation réelle n'a pas pu être exécutée pendant l'audit (service fermé, accord requis, dépendance externe). | À valider avant toute conclusion de livraison. |

### 1.2 Chiffres de référence (matrice)

| Statut | Nombre | Pourcentage |
|---|---:|---:|
| FONCTIONNELLE | 32 | 40,5 % |
| PARTIELLE | 19 | 24,1 % |
| DÉFAILLANTE | 12 | 15,2 % |
| NON TESTÉE | 3 | 3,8 % |
| ABSENTE | 13 | 16,5 % |
| **Total** | **79** | **100 %** (arrondi) |

> Le taux de tests PHPUnit verts (631/668, soit 94,5 %) ne doit pas être confondu avec le taux de complétion fonctionnelle (32/79 fonctionnalités pleinement fonctionnelles, soit 40,5 %).

---

## 2. Fonctionnalités manquantes ou défaillantes par priorité

### 2.1 P0 — Bloquant pour un pilote réel ou pour la crédibilité du produit

Ces points doivent être traités avant toute mise en production ou pilote avec de vrais utilisateurs.

#### P0-1 — Test de positionnement : statut brouillon/publié, diagnostic et gating obligatoire

- **Statut actuel :** DÉFAILLANTE (statut/publication/diagnostic) + ABSENTE (gating).
- **Modules :** D, E, F.
- **Ce qui manque ou échoue :**
  - `TestPositionnement` ne déclare pas les constantes `STATUT_BROUILLON` et `STATUT_PUBLIE`, et `statutTestPositionnement` n'est pas persisté/fillable de façon exploitable.
  - `AdminPositionnementDiagnosticTest` : **6 erreurs** (`Undefined constant ... STATUT_PUBLIE`) ; le diagnostic admin (validation, commentaire, révision, rejet de statut invalide, contrôle d'accès) ne peut pas être exécuté par les tests de contrat.
  - `StudentPositionnementPublicationTest` : **2 erreurs** (`STATUT_BROUILLON` inexistant) ; un test brouillon n'est pas masqué à l'étudiant.
  - Scénario 23 étapes, **étape 13 PARTIELLE** : statut `BROUILLON` demandé à la création, mais statut persisté `PUBLIE` (le statut est ignoré/écrasé).
  - **Gating absent** : `PositionnementRequiredException` n'est jamais levée ; aucun contrôle dans `EtudiantCoursService`, `ProgressionService`, `TentativeService` ou `StudentExamController` n'impose le positionnement avant l'accès au parcours ou aux examens.
  - Questions `TEXTE`/`AUTRE` : correction laissée à `null`, sans barème/critère exploitable ; génération IA de questions : brouillon QCM non persisté, aucun fallback.
- **Preuves :** suites `AdminPositionnementDiagnosticTest`, `StudentPositionnementPublicationTest`, `StudentPositionnementTest` (vert pour le QCM), résultat du scénario isolé (`scenario_audit_result.json`), inspection `app/Models/TestPositionnement.php`, contrôleurs et services positionnement.
- **Impact :** un test non publié peut être visible/soumissible ; le parcours annoncé comme conditionné ne l'est pas ; le diagnostic admin est inutilisable.
- **Critères de sortie :** constantes/colonnes/fillable/validation en place ; test brouillon invisible et non soumissible puis publiable ; scénario étape 13 = PASS ; gating effectif et testé sur cours/parcours/tentatives/examens ; diagnostic admin validé par tests.

#### P0-2 — Groupe multi-cours, catalogue et activation après affectation

- **Statut actuel :** DÉFAILLANTE.
- **Module :** B (impact C, G).
- **Ce qui manque ou échoue :**
  - `App\Models\Groupe::coursAssocies()` n'existe pas.
  - Route `/api/etudiant/cours/catalogue` absente.
  - Le pivot `groupe_cours` n'est pas exploité par les services d'accès aux cours et le périmètre RAG/chatbot.
  - Flux d'activation après inscription/affectation non conforme : le compte inscrit doit attendre l'affectation à un groupe puis l'activation.
  - Synchronisation du pivot lors de la création/mise à jour d'un groupe non couverte.
- **Preuves :** `GroupeMultiCoursCatalogueTest` : **6 erreurs** (`Call to undefined method App\Models\Groupe::coursAssocies()`).
- **Impact :** un groupe ne peut pas réellement donner accès à plusieurs cours ; les étudiants voient le mauvais périmètre de cours/RAG ; le parcours d'inscription/affectation est incomplet.
- **Critères de sortie :** relation et pivot synchronisés ; catalogue publié avec drapeaux d'accès ; accès lecture et périmètre RAG limités aux cours du pivot ; activation après affectation ; 6 tests verts.

#### P0-3 — Image de couverture des cours

- **Statut actuel :** DÉFAILLANTE.
- **Module :** C.
- **Ce qui manque ou échoue :**
  - Routes `/api/admin/cours/{id}/image-couverture` (upload/remplacement/suppression) et `/api/cours/{id}/image-couverture` (lecture privée) absentes → **404**.
  - `ImageCouvertureController` existe mais n'est pas branché dans `routes/api.php`.
  - Comportements attendus non assurés : stockage privé, validation image sans SVG, remplacement avec suppression de l'ancien fichier, suppression idempotente, refus taille excessive, contrôle d'accès admin/étudiant/groupe/brouillon, 404 si aucune couverture.
- **Preuves :** `AdminCoursImageCouvertureTest` : **10 échecs**.
- **Impact :** impossibilité d'illustrer les cours et d'afficher une couverture protégée ; contrat admin/étudiant non tenu.
- **Critères de sortie :** routes branchées derrière les bons middlewares ; stockage privé et validation ; 10 tests verts ; scénario upload/lecture/remplacement/suppression vérifié.

#### P0-4 — Vidéos externes par URL (`urlExterne`)

- **Statut actuel :** DÉFAILLANTE.
- **Module :** C.
- **Ce qui manque ou échoue :**
  - `StoreRessourceRequest` et `UpdateRessourceRequest` exigent encore un fichier et n'acceptent pas `urlExterne`.
  - `RessourceService` ne normalise, ne stocke ni ne met à jour l'URL externe.
  - La migration ajoute seulement la colonne, sans logique applicative.
  - Règles attendues absentes : normalisation YouTube/Vimeo, refus HTTP/domaines non autorisés, refus d'URL pour type non vidéo, refus fichier + URL simultanés, non-téléchargeabilité d'une vidéo externe, transition fichier → URL, refus étudiant.
- **Preuves :** `ExternalVideoRessourceTest` : **7 échecs**.
- **Impact :** les vidéos externes ne peuvent pas être ajoutées ou lues ; la promesse « vidéo pédagogique » est limitée aux fichiers locaux.
- **Critères de sortie :** validation et service complets ; chemins de téléchargement refusés pour l'externe ; 7 tests verts.

#### P0-5 — Types de défis IA non-QCM (ENIGME, OUVERTE, LIAISON/ASSOCIATION, VIDEO_INTERACTIVE, VRAI_FAUX)

- **Statut actuel :** DÉFAILLANTE (ENIGME, OUVERTE, LIAISON, VIDEO_INTERACTIVE) + PARTIELLE (VRAI_FAUX).
- **Modules :** E, J (frontend).
- **Ce qui manque ou échoue :**
  - `TentativeService` impose QCM-only (`lignes 48/137`) → réponses **422 au lieu de 200**.
  - `Defi::TYPE_OUVERT` n'existe pas → erreur fatale dans `SalleDefiGenerationService`.
  - `DefiCorrectionService` limité au QCM ; aucune correction IA de défi ouvert contre critères (et cas rejeté IA score 0) ; scoring `LIAISON` seulement si mapping complet non implémenté.
  - ENIGME : générée avec questions QCM mais refusée au démarrage ; VIDEO_INTERACTIVE : configuration générée mais non démarrable ; VRAI_FAUX : mappé QCM avec collision d'unicité et libellés non vérifiés.
  - Frontend : soumission étudiante limitée à `selectedOptionIds`, rendu incomplet des défis non-QCM, `saveQuestions`/`saveHints` mock-only.
  - `TentativeTypesTest` : **4 échecs**.
- **Preuves :** `TentativeTypesTest`, `TentativeService.php`, `DefiCorrectionService`, `SalleDefiGenerationService`, inspection des composants frontend de jeu.
- **Impact :** la promesse multi-types de défis IA n'est pas tenue ; les étudiants reçoivent des erreurs sur les types annoncés.
- **Critères de sortie :** modèle/service/correction/validation gèrent chaque type ou le périmètre V1 est explicitement réduit et documenté ; frontend capable de rendre et soumettre chaque type retenu ; 4 tests verts ; scénario de jeu par type.

#### P0-6 — Incohérence des triggers MySQL `conversation_ia` (chatbot et compagnon)

- **Statut actuel :** DÉFAILLANTE (établie par inspection statique ; NON TESTÉE sur MySQL réel).
- **Module :** G.
- **Ce qui manque ou échoue :**
  - `trg_before_insert_conversation_ia` / `trg_before_update_conversation_ia` exigent :
    - `CHATBOT_COURS` : `idChapitre IS NOT NULL` **et** `idPersonnage IS NULL` ;
    - `COMPAGNON_JEU` : `idChapitre IS NULL` **et** `idPersonnage IS NOT NULL`.
  - `CompanionService::startConversation` renseigne `idChapitre` pour `COMPAGNON_JEU` lorsqu'une salle est fournie → rejet MySQL attendu.
  - `ChatbotService` accepte `idChapitre = null` dans certains flux `CHATBOT_COURS` → rejet MySQL attendu.
  - Les tests PHPUnit SQLite ne déclenchent pas ces triggers : l'étape 21 du scénario est un faux positif SQLite.
- **Preuves :** `questlearn_ai_final_v3.sql` (~lignes 709–731), `app/Services/AI/CompanionService.php`, `app/Services/AI/ChatbotService.php`, inspection des tests (SQLite).
- **Impact :** en MySQL réel, la création de conversation compagnon avec salle et certains démarrages de chatbot peuvent échouer.
- **Critères de sortie :** services alignés sur le schéma (ou schéma/triggers corrigés par migration) ; test d'intégration MySQL réel des triggers ; scénario 23 étapes rejoué sur MySQL isolé.

#### P0-7 — Frontend factice, mocks résiduels et build production en échec

- **Statut actuel :** DÉFAILLANTE.
- **Modules :** J (impact A–I).
- **Ce qui manque ou échoue :**
  - Pages admin critiques routées mais codées en dur / boutons sans action : `AdminChaptersView`, `AdminExamsView`, `AdminStatisticsView`, `AdminSettingsView`.
  - `AdminNotificationsPage` existe et appelle les bons endpoints mais n'est pas routée ; `NotificationPopover` utilise des données factices ; `AdminDashboardPage` mélange API et `MOCK_USERS_LIST`.
  - Services qui fuient ou forcent des mocks même lorsque `VITE_USE_MOCK_DATA=false` :
    - `StudentDashboardService` étale le mock dashboard ;
    - `StudentGameService` code XP/niveau/salles en dur ;
    - `ChallengeQuestionService.saveQuestions/saveHints` mock-only ;
    - `ChallengeValidationService` groupes/décisions mock ;
    - `aiAnalysisService` retombe silencieusement sur `MockAIAnalysisService` en cas d'erreur.
  - `VITE_USE_MOCK_DATA` est `true` par défaut dans `.env.example` ; le mode mock reste actif en dev sauf valeur exactement `'false'`.
  - `npm run build` échoue : `Error: Production VITE_API_URL must use HTTPS and cannot point to localhost.`
  - Tests frontend verts mais mock-only/offline (`MockAuthService`, Axios contrôlé, fonctions pures), sans navigateur réel ni CI.
  - Écrans/vues legacy morts et encodage (mojibake) dans certains fichiers.
- **Preuves :** `AppRoutes.tsx`, services et vues listés, `npm run build`, `npx tsc -b`, `npx oxlint`, inspection `frontend/src/tests`, `frontend/.env.example`.
- **Impact :** administrateurs et étudiants peuvent voir des données fictives, croire à des actions non exécutées, ou ne pas accéder à des fonctionnalités existantes ; la production n'est pas livrable en l'état.
- **Critères de sortie :** aucun mock/fake lorsque mode API actif ; écrans admin branchés sur l'API ou retirés ; notifications routées ; fallback mock supprimé côté production ; build production réussi avec URL HTTPS ; tests navigateur réels ajoutés.

---

### 2.2 P1 — Important avant V1 (ou après les P0)

#### P1-1 — Streaming du chatbot et annulation côté client

- **Statut :** ABSENTE.
- **Modules :** G, J.
- **Constat :** routes Laravel `/api/etudiant/ai/course-conversations/{id}/messages/stream` et FastAPI `/v1/chat/stream` absentes (404) ; `ChatbotStreamingTest` : **2 échecs** ; aucun `EventSource`/`AbortController` côté React ; l'appel bloque jusqu'à 180 s sans bouton stop.
- **Attendu :** décider du périmètre V1 (streaming retenu ou différé/documenté), puis implémenter relais tokens + persistance de l'échange, persistance vide en cas d'erreur de streaming, annulation frontend.
- **Preuve :** `ChatbotStreamingTest`, audit RAG live (`/v1/chat/stream` → 404), inspection frontend.

#### P1-2 — Compagnon IA : clôture, contexte de salle, rôles, garde-fou, transaction

- **Statut :** PARTIELLE / DÉFAILLANTE sur plusieurs points.
- **Module :** G.
- **Manques :**
  - aucune route de clôture pour `compagnon-conversations` ;
  - `CompanionService` n'injecte jamais `idSalle` dans `PedagogicalContextService::buildCompanionContext` → contexte de mission absent du prompt ;
  - rôles d'historique bruts (`ETUDIANT`/`IA`) non normalisés au format chat attendu ;
  - règle « ne pas donner la solution finale » uniquement dans le prompt, sans garde-fou de sortie ;
  - appel IA réseau effectué à l'intérieur de `DB::transaction` (transaction longue/verrouillage).
- **Preuve :** `CompanionService.php`, `CompanionController.php`, `PedagogicalContextService.php`, `AIChatbotCompanionTest` (vert en SQLite uniquement).

#### P1-3 — Indexation RAG lors de la publication d'un cours et suivi de l'état

- **Statut :** PARTIELLE / ABSENTE pour le déclenchement à la publication.
- **Modules :** C, G.
- **Constat :** `RagAutoIndexingService` saute les cours non publiés ; aucune réindexation automatique au moment de `publierCours` ; scénario étape 5 : aucun appel RAG au upload brouillon ; seule la commande `questlearn:rag-index --course=...` permet une synchro ciblée.
- **Attendu :** déclencher l'indexation (ou une file de rattrapage) à la publication et afficher/exploiter l'état d'indexation ; garder l'indexation idempotente et bornée.

#### P1-4 — Seeders des règles XP et des badges

- **Statut :** ABSENTE.
- **Module :** H.
- **Constat :** aucun seeder de règles XP/badges dans `database/seeders` (seuls `ChatbotDemoSeeder` et `SimulationDemoSeeder` existent). Sur une base neuve, les tables sont vides → XP ignoré et badges indisponibles.
- **Preuve :** inspection `database/seeders`, `XPService`, `BadgeService`, `GamificationApiTest`.

#### P1-5 — Throttling des routes IA et des parcours coûteux

- **Statut :** DÉFAILLANTE (sécurité transverse).
- **Modules :** G, E, F, J.
- **Constat :**
  - 5 routes de génération IA admin sans `throttle:ai-admin` : `generate-chapters-from-pdf`, `generate-lesson`, `generate-lessons-from-pdf`, `generate-content`, `generate-questions` (alors que le limiteur `ai-admin` 5/min existe et protège 5 autres routes).
  - Pas de limiteur dédié sur `start`/`reponses`/`submit` tentatives, soumission positionnement, `exams/{id}/start`, `exams/{id}/submit`, `simulations/{id}/attempts`.
- **Preuve :** `routes/api.php` (270 routes API inspectées), `SecurityV1Test` (limiteur `ai-chat` testé).

#### P1-6 — Upload SVG et durcissement du stockage

- **Statut :** PARTIELLE.
- **Module :** C, J.
- **Constat :** `StoreRessourceRequest`/`UpdateRessourceRequest` autorisent `mimes:jpg,jpeg,png,webp,gif,svg`, alors que les images de couverture/personnages/salles excluent SVG.
- **Attendu :** retirer SVG ou servir tous les fichiers avec `Content-Disposition: attachment`, `X-Content-Type-Options: nosniff` et type MIME sûr ; limiter aux formats raster si possible.

#### P1-7 — Défense en profondeur des FormRequests

- **Statut :** PARTIELLE.
- **Module :** J.
- **Constat :** **39 FormRequests sur 52** retournent `authorize(): true` ; l'autorisation repose sur les middlewares de route. Toute route mal protégée ou réutilisée devient ouverte.
- **Attendu :** compléter les `authorize()` ou centraliser/documenter la politique ; ajouter des tests d'accès négatifs par route.

#### P1-8 — Harmonisation de la configuration IA et fournisseurs réels

- **Statut :** DÉFAILLANTE (configuration) / NON TESTÉE (fournisseurs réels).
- **Modules :** C, D, E, F, G.
- **Constats :**
  - `.env.example` : `AI_PROVIDER=cloudflare` + `AI_MODEL=gemini-3.5-flash` + `AI_BASE_URL` Google Gemini (contradiction).
  - `config/services.php` : défaut `provider=gemini`, modèle `gemini-3.5-flash`.
  - `SalleDefiGenerationService` ignore `AI_PROVIDER` et exige la configuration agent Cloudflare.
  - `CloudflareEmbeddingClient` présent mais non branché.
  - Timeouts/seuils divergents entre `.env.example`, `config/services.php`, `rag_service/.env.example` et défauts Python.
  - Fournisseurs Cloudflare/xAI jamais appelés en réel pendant l'audit ; pas de fallback en cas d'échec.
  - `chat.py` : garde 403 « au moins un cours autorisé » inatteignable car Pydantic `min_length=1` renvoie 422 avant la route.
- **Attendu :** une seule source de vérité de configuration, fournisseur/modèle/timeouts cohérents, validation réelle encadrée, fallback explicite, contrat d'erreur RAG corrigé.

#### P1-9 — Endpoints d'administration manquants

- **Statut :** ABSENTE.
- **Modules :** B, C, F.
- **Manques :**
  - suppression définitive d'un étudiant ;
  - réinitialisation admin du mot de passe étudiant ;
  - suppression d'un groupe ;
  - suppression d'un cours ;
  - suppression d'un examen et régénération ;
  - paramètres généraux de la plateforme (l'écran `AdminSettingsView` est factice, aucune API).
- **Preuve :** `routes/api.php` (routes DELETE absentes), `AdminSettingsView`, `AdminExamController`, `AdminEtudiantController`, `AdminGroupeController`, `AdminCoursController`.

#### P1-10 — Cycle de vie du compte étudiant / profil

- **Statut :** ABSENTE.
- **Module :** A.
- **Manques :** modification du profil, changement de mot de passe, avatar, suppression de compte ; gestion des comptes admin (création/réinitialisation/suppression) ; vérification d'adresse email (P2) ; politiques email/mot de passe non harmonisées.
- **Preuve :** routes/contrôleurs auth et `UtilisateurController::me()` uniquement.

#### P1-11 — Notifications administratives et contrat de décision

- **Statut :** PARTIELLE.
- **Module :** B.
- **Constats :**
  - `AdminNotificationsPage` non routée dans `AppRoutes.tsx` alors que la sidebar pointe `/admin/notifications` ;
  - `NotificationPopover` factice ;
  - route `POST /api/admin/students/{id}/challenges/{challengeId}/decision` incohérente avec `storeDecision` qui attend `idNotification`.
- **Attendu :** route branchée, données réelles, contrat de décision aligné et testé.

#### P1-12 — Nettoyage chapitre et cohérence des ressources

- **Statut :** PARTIELLE.
- **Module :** C.
- **Constat :** la suppression d'un chapitre peut laisser des ressources rattachées au chapitre (hors leçons) orphelines ; les fichiers associés ne sont pas toujours nettoyés.
- **Attendu :** suppression transactionnelle et nettoyage complet, y compris fichiers partagés (ne pas supprimer un fichier encore référencé).

#### P1-13 — Déblocage générique du TEST_FINAL et adaptation de difficulté

- **Statut :** PARTIELLE.
- **Module :** E.
- **Constats :**
  - `ProgressionService` exige exactement 5 niveaux terminés pour le TEST_FINAL (rigide si le parcours a une autre taille).
  - `DifficultyTrackingService` est consulté en lecture mais n'alimente pas la génération de défis ; la difficulté dépend de l'ordre de salle ou de l'admin.
  - `HintService` compare `in_array` strict sans cast `(int)` (risque selon type JSON) ; `EtudiantDefiResource` pourrait exposer `contenuIndice` si la relation est chargée sans contrôle.
  - `VRAI_FAUX` : libellés et collision d'unicité avec QCM à vérifier.
- **Attendu :** règle de déblocage paramétrée par parcours, difficulté réellement consommée, types/indices durcis.

#### P1-14 — Notifications/décisions, cache dashboards et gouvernance OAuth/secrets

- **Statut :** PARTIELLE / en attente.
- **Modules :** B, I, A, J.
- **Constats :**
  - caches dashboard admin 180–300 s sans invalidation après mutation ;
  - Google OAuth : URIs de redirection non enregistrées, rotation du client secret Google divulgué en attente, sous-domaine InfinityFree permanent en attente ;
  - transport email réel de réinitialisation non testé ;
  - `config diff` Supabase en attente d'accord explicite.
- **Attendu :** invalidation/versionnement du cache, gouvernance secrets et OAuth, test SMTP réel, accord explicite pour les écritures Supabase.

#### P1-15 — Validation réelle MySQL, navigateur et CI

- **Statut :** NON TESTÉE (processus de validation manquant).
- **Modules :** J.
- **Constats :**
  - PHPUnit sur SQLite `:memory:` uniquement → triggers MySQL non exercés ;
  - Apache 80, Vite 5173, FastAPI 8010 fermés pendant l'audit → aucun E2E navigateur réel ; tests frontend mock-only ;
  - aucun runner de tests frontend réel ni CI ;
  - `tsconfig` non strict ; 103 avertissements oxlint.
- **Attendu :** base MySQL de test isolée + tests de triggers ; E2E navigateur contre API réelle ; CI lint + tests + build ; contrat de test clair (mock vs intégration).

---

### 2.3 P2 — Qualité, finitions et évolutions non bloquantes

#### P2-1 — Classement / leaderboard étudiant

- **Statut :** ABSENTE. Aucune route, contrôleur, service ou composant de classement. À arbitrer dans le périmètre V1 ou différer.

#### P2-2 — Double récompense / double XP

- **Statut :** ABSENTE. Aucune règle, colonne ou logique. À arbitrer.

#### P2-3 — Feedback/explication pédagogique par question

- **Statut :** ABSENTE. Aucun champ `explication` dans `question_defi`/`reponse_etudiant` ; les ressources étudiantes n'exposent pas de feedback explicatif.

#### P2-4 — Vérification d'adresse email

- **Statut :** ABSENTE. Aucun champ/flux de vérification.

#### P2-5 — Simulation : mise à jour, suppression et régénération

- **Statut :** PARTIELLE. `SimulationTest` (3 tests verts) couvre génération/approbation/publication/jeu ; mise à jour/suppression/regénération absentes ; fournisseur IA externe non vérifié.

#### P2-6 — Contrats d'erreur et robustesse RAG

- **Statut :** PARTIELLE.
- Garde 403 inatteignable dans `chat.py` (Pydantic `min_length=1` → 422) ; Chroma sans authentification (loopback actuellement) ; verrou global `asyncio.Lock` sérialisant Ollama ; `RAG_MIN_SIMILARITY` par défaut à vérifier.

#### P2-7 — Qualité frontend et documentation

- **Statut :** PARTIELLE.
- `tsconfig` non strict ; 103 avertissements oxlint ; bundle principal 1 861,73 kB (alerte chunk > 500 kB) ; vues legacy mortes ; encodage/mojibake ; documentation obsolète (streaming/statuts) ; alias `/student` incomplet ; thème sombre par défaut ; erreurs silencieusement avalées dans profil/missions/résultats/accès leçons ; accessibilité.

#### P2-8 — Observabilité et exploitation

- **Statut :** ABSENTE / à compléter.
- Niveaux de log, traçabilité des appels IA, métriques d'échec RAG/LLM, alerting, procédure de sauvegarde/restauration testée, audit log des actions admin.

#### P2-9 — Évolution Supabase hébergé

- **Statut :** NON TESTÉE (bloquée par accord explicite).
- `config push` (2 changements Auth) et migration Postgres + copie de données non exécutés. Le dry-run local Postgres 17 a validé 29 migrations et 50 tables. Les triggers MySQL ne sont pas transposés automatiquement : à traiter/valider dans la cible Postgres. Ne jamais committer `.env`.

---

## 3. Synthèse quantitative des manques

### 3.1 Par statut et par priorité

| Priorité | Nombre de chantiers | Statuts concernés (un chantier peut en cumuler plusieurs) |
|---|---:|---|
| P0 | **7** | Principalement DÉFAILLANTE (contrats en échec, routes mortes, triggers incohérents), avec des parties ABSENTES (gating positionnement, nettoyage frontend) classées P0 car bloquantes. |
| P1 | **15** | ABSENTE (P1-1, P1-4, P1-9, P1-10), DÉFAILLANTE (P1-5, P1-8, P1-15…), PARTIELLE (P1-2, P1-3, P1-6, P1-7, P1-11 à P1-14), NON TESTÉE (P1-8 fournisseurs réels, P1-15 validation réelle). |
| P2 | **9** | ABSENTE (P2-1 à P2-4, P2-8), PARTIELLE (P2-5 à P2-7), NON TESTÉE (P2-9 Supabase hébergé en attente d'accord). |

### 3.2 Top 5 des problèmes les plus critiques

1. **Positionnement non maîtrisé de bout en bout** : statut brouillon/publié non géré (8 erreurs de tests, étape 13 persistée `PUBLIE`), diagnostic admin en échec, aucun gating avant parcours/examens.
2. **Défis IA non-QCM inexploitables** : `TentativeService` QCM-only (4 échecs), `Defi::TYPE_OUVERT` inexistant, ENIGME/LIAISON/VIDEO_INTERACTIVE non jouables, frontend limité au QCM.
3. **Frontend non fiable pour un pilote** : pages admin factices, mocks résiduels même en mode API, fallback mock silencieux, notifications non routées, build production en échec.
4. **Contrats API en échec et fonctionnalités annoncées absentes** : image de couverture (10 échecs, 404), vidéos externes (7 échecs), multi-cours/catalogue (6 erreurs), streaming chatbot (2 échecs + 404 live).
5. **Incohérences schéma/triggers MySQL et sécurité transverse** : triggers `conversation_ia` contredits par les services, 5 routes IA sans throttle, tentatives/examens/positionnement sans limiteur, SVG autorisé, 39/52 FormRequest à `authorize(): true`, config IA incohérente.

---

## 4. Ce qui n'est pas un manque (acquis à préserver)

- Backend nominal : auth Sanctum/rôles, étudiants/groupes, cours/chapitres/leçons/ressources, parcours/salles/étapes, QCM et tentatives, examens QCM, chatbot RAG non-streaming, gamification (étoiles/XP/badges) et dashboards API.
- Service RAG FastAPI : 81 tests pytest verts + audit live réel Ollama/Chroma réussi (health, upsert idempotent, search, chat, isolation, auth 401, delete).
- Robustesse : stockage privé, contrôle d'accès et ownership largement testés, RAG fail-closed, CORS/en-têtes/rate limits auth, garde-fous production seeders/mocks IA.
- Scénario 23 étapes : 22 PASS, 1 PARTIEL, 0 FAIL en SQLite + fournisseurs simulés — base saine à ne pas casser lors des corrections.

---

## 5. Conclusion

Les manques ne sont pas dispersés : ils se concentrent sur **sept chantiers P0** clairement identifiés et prouvés (tests rouges, routes 404, erreurs fatales, incohérences de triggers, écrans factices). Le socle backend/RAG est suffisamment solide pour être conservé et étendu plutôt que réécrit. Le plan ordonné, les dépendances, les estimations et les critères d'acceptation sont détaillés dans `PLAN_DE_DEVELOPPEMENT_V1.md`. Aucune correction n'a été engagée pendant cet audit.
