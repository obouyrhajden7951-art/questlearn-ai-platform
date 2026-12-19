# Rapport des tests API et applicatifs — QuestLearn AI

**Date :** 17 décembre 2026  
**Objet :** exécution réelle des suites de tests disponibles, analyse des échecs et couverture effective du backend Laravel, du frontend et des intégrations isolées.  
**Principe :** aucun test destructif sur MySQL `questlearn_ai` ; aucune écriture sur Supabase hébergé ; aucune correction de code.

---

## 1. Environnement d'exécution

| Composant | État / version constatée |
|---|---|
| PHP | 8.6.0 |
| Laravel | 13 (selon le projet ; `php artisan test` n'existe pas ici) |
| PHPUnit | 11.5.58 |
| Base des tests PHPUnit | SQLite `:memory:` (configuration `phpunit.xml`) — isolée de MySQL |
| Python RAG | Python 3.15.2 (`C:\Users\ASUS\AppData\Local\Python\bin\python3.exe`) |
| pytest | 9.2.0 |
| FastAPI | 0.165.0 |
| Node / frontend | React 19 / Vite ; scripts `tsx` |
| Ollama | 11434 accessible (`llama3.2:3b`, `bge-m3:latest`, `qwen2.5:3b`) |
| Chroma existant | conteneur `questlearn-chroma` (127.0.0.1:8000) ; non utilisé pour l'audit isolé |
| Chroma audit | conteneur temporaire `questlearn-chroma-audit` (127.0.0.1:8001), supprimé après audit |
| FastAPI audit | instance temporaire 127.0.0.1:8011, token d'audit temporaire, collection `questlearn_audit_tmp`, arrêtée après audit |
| MySQL XAMPP | 3306 ouvert, mais **non ciblé par les tests** |
| Apache 80 / Vite 5173 / FastAPI 8010 d'origine | fermés pendant l'audit |
| Supabase hébergé | lecture seule uniquement (projet lié, santé API/Auth/Storage) |

**Fichiers de sortie temporaires utilisés :**
- `%TEMP%\phpunit_audit.txt` — sortie complète PHPUnit.
- `%TEMP%\opencode\ScenarioAuditTest.php` — test de scénario 23 étapes hors dépôt.
- `%TEMP%\opencode\scenario_audit_result.json`, `scenario_steps.txt`, `scenario_phpunit.txt`.
- `%TEMP%\opencode\rag_live_audit.py`, `rag-audit.out.log`, `rag-audit.err.log`.

---

## 2. Suite PHPUnit complète

### 2.1 Commande et résultat

```powershell
php vendor/phpunit/phpunit/phpunit --colors=never
```

**Résultat exact :**

```text
Tests: 668, Assertions: 2347, Errors: 14, Failures: 23.
```

- **631 tests verts** sur 668, soit **94,46 %**.
- **14 erreurs** (exceptions PHP/erreurs de code) et **23 échecs** (assertions fonctionnelles non satisfaites), répartis sur **7 suites**.
- Aucun test marqué skipped/incomplete/risky dans cette exécution.

### 2.2 Détail des 7 suites en échec

| Suite | Tests en échec | Type | Cause technique / preuve |
|---|---:|---|---|
| `AdminPositionnementDiagnosticTest` | 6 | Erreurs | `Undefined constant App\Models\TestPositionnement::STATUT_PUBLIE` ; modèle sans constante ni champ `statutTestPositionnement` exploitable. |
| `GroupeMultiCoursCatalogueTest` | 6 | Erreurs | `Call to undefined method App\Models\Groupe::coursAssocies()` ; route catalogue absente ; pivot multi-cours non exploité ; flux d'activation/affectation non conforme. |
| `StudentPositionnementPublicationTest` | 2 | Erreurs | `STATUT_BROUILLON` inexistant ; pas de filtrage brouillon/publié dans `StudentPositionnementController`. |
| `AdminCoursImageCouvertureTest` | 10 | Échecs | Routes `/api/admin/cours/{id}/image-couverture` et `/api/cours/{id}/image-couverture` absentes → 404 ; upload/remplacement/suppression/lecture privée non branchés malgré `ImageCouvertureController`. |
| `ExternalVideoRessourceTest` | 7 | Échecs | `urlExterne` non acceptée par `Store/UpdateRessourceRequest` ni traitée par `RessourceService` ; validation exige encore un fichier ; la migration ajoute seulement la colonne. |
| `ChatbotStreamingTest` | 2 | Échecs | Routes `/api/etudiant/ai/course-conversations/{id}/messages/stream` et FastAPI `/v1/chat/stream` absentes → 404 ; persistance d'échange en streaming non implémentée. |
| `TentativeTypesTest` | 4 | Échecs | Réponses 422 au lieu de 200 : `TentativeService` impose QCM-only (`lignes 48/137`) ; ENIGME, OUVERTE, LIAISON non jouables/corrigées ; `Defi::TYPE_OUVERT` inexistant. |
| **Total** | **37** | 14 erreurs + 23 échecs | |

### 2.3 Liste exacte des tests non verts

**Erreurs (14)**
- `AdminPositionnementDiagnosticTest` : `test_admin_can_validate_diagnostic_without_changing_score`, `test_resubmitting_same_status_is_rejected`, `test_admin_can_revise_a_validated_diagnostic`, `test_invalid_status_is_rejected`, `test_student_cannot_validate_a_diagnostic`, `test_unknown_result_or_test_returns_404`.
- `GroupeMultiCoursCatalogueTest` : `test_catalogue_shows_all_published_courses_with_access_flags`, `test_accessible_courses_include_pivot_course_only`, `test_student_reads_pivot_course_but_not_other_group_course`, `test_chat_scope_includes_pivot_course`, `test_registered_account_waits_for_group_assignment_then_activation`, `test_admin_group_creation_and_update_sync_pivot_courses`.
- `StudentPositionnementPublicationTest` : `test_draft_test_is_invisible_to_the_group_student`, `test_draft_test_cannot_be_submitted_then_becomes_available_after_publication`.

**Échecs (23)**
- `AdminCoursImageCouvertureTest` (10) : upload stocké privé, remplacement supprimant l'ancien fichier, suppression idempotente, rejet non-image/SVG, rejet taille excessive, auth admin/cours existant, lecture admin/étudiant autorisé, refus autre groupe/invité, refus invité upload/lecture, refus étudiant sur cours brouillon, absence de couverture → 404/URL nulle.
- `ExternalVideoRessourceTest` (7) : normalisation YouTube/Vimeo, refus domaine HTTP/non autorisé, refus URL pour type non vidéo, refus fichier+URL, refus téléchargement vidéo externe, mise à jour fichier→URL, refus étudiant.
- `ChatbotStreamingTest` (2) : relais des tokens + persistance de l'échange, persistance vide en cas d'erreur de streaming.
- `TentativeTypesTest` (4) : ENIGME accepte réponses QCM, OUVERTE corrigée par IA contre critères, OUVERTE rejetée par IA score 0, LIAISON score uniquement si mapping complet.

### 2.4 Tests verts notables (échantillon de couverture réelle)

Les suites suivantes ne figurent pas dans les échecs et ont donc passé dans cette exécution :
- Auth : `LoginTest`, `RegisterTest`, `LogoutTest`, `MeTest`, `RoleAccessTest`, `GoogleAuthTest`.
- Admin : `AdminEtudiantTest` (11), `AdminGroupeTest` (10), `AdminCoursTest` (6), `AdminChapitreTest`, `AdminLeconTest`, `AdminRessourceTest` (8), `AdminParcoursTest`, `AdminEtapeParcoursTest`, `AdminSalleTest`, `AdminPersonnageIATest`, `AdminDefiTest`, `DefiRetraitTest`, `AdminQuestionIndiceTest`, `AdminExamTest` (9), `AdminPositionnementTest` (6), `AdminDashboardTest` (15), `UserFeedbackTest`, `CommentairesTest`.
- Étudiant : `EtudiantCoursAccessTest` (5), `EtudiantEspaceTest`, `EtudiantJeuTest` (11), `EtudiantDefiTest` (6), `TentativeCorrectionTest`, `GamificationProgressionTest`, `StudentPositionnementTest` (8), `StudentExamTest` (13), `StudentDashboardTest` (15), `StudentAccessSecurityTest` (7), `AIChatbotCompanionTest` (14), `ParcoursSalleCompletE2ETest`, `ParcoursEtudiantV1E2ETest`.
- IA/RAG : `ChatbotRagIntegrationTest`, `RagAutoIndexingTest`, `RagCourseIndexingTest`, `RagServiceClientTest`, `RagServiceSearchTest`, `AIAnalysisTest`, `AgentApiTest`, `AgentOrchestratorTest`, `SearchCourseContentToolTest`, `CloudflareAIClientTest`.
- Gamification : `XPServiceTest`, `XPEventIntegrationTest`, `XPServiceTest`, `BadgeServiceTest`, `BadgeEventIntegrationTest`, `BadgeStructureTest`, `GamificationApiTest`.
- Sécurité/qualité : `SecurityV1Test` (12), `SimulationTest` (3), `ChapterLessonGenerationTest`, `CourseChapterGenerationTest`, `SalleDefiGenerationTest`, `PositionnementAiGenerationTest`, `SupabaseStorageTest`, `E2EDatabaseGuardTest`, `RessourceStorageTest`.

> Les tests verts prouvent la logique Laravel en SQLite avec fakes/mocks pour les dépendances externes. Ils ne prouvent ni les triggers MySQL, ni le rendu navigateur, ni les fournisseurs IA réels.

---

## 3. Scénario complet admin/étudiant en 23 étapes

### 3.1 Dispositif

- Test PHPUnit temporaire : `C:\Users\ASUS\AppData\Local\Temp\opencode\ScenarioAuditTest.php`, namespace `Tests\Feature\Audit`, exécuté avec la configuration du projet (SQLite `:memory:`).
- Données créées en base isolée uniquement : 1 admin (créé directement en base car aucun seeder admin par défaut), 1 cours, 1 chapitre, 1 leçon, 1 PDF, 1 parcours, 1 salle, 1 étape, 1 groupe, 1 étudiant, 1 test de positionnement, 1 personnage, 1 défi QCM + question + indice, 1 examen QCM.
- Externalités simulées : `Http::fake` pour RAG (`/v1/documents`, `/v1/search`, `/v1/chat`) et Cloudflare (`/ai/v1/chat/completions`) ; mock `AIServiceInterface` pour le compagnon. Les middlewares, contrôleurs, services, modèles, transactions, Sanctum et validations sont réels.
- Commande exécutée :
  ```powershell
  php vendor/phpunit/phpunit/phpunit "%TEMP%\opencode\ScenarioAuditTest.php" --colors=never
  ```
- Résultat PHPUnit : `OK (1 test, 1 assertion)` ; résultat JSON : **22 PASS, 1 PARTIAL, 0 FAIL**.

### 3.2 Résultats

| # | Étape | Statut | Détail observé |
|---:|---|---|---|
| 1 | Connexion administrateur | PASS | Login 200, `/auth/me` rôle `ADMIN`. |
| 2 | Création du cours (brouillon) | PASS | 201, `idCours=1`, `BROUILLON`. |
| 3 | Création du chapitre | PASS | 201, `idChapitre=1`. |
| 4 | Création de la leçon | PASS | 201, `idLecon=1`. |
| 5 | Upload PDF sur la leçon + indexation RAG | PASS* | 201, `idRessource=1`, **appel indexation RAG=non** (cours brouillon). |
| 6 | Création du parcours pédagogique | PASS | 201, `idParcours=1`. |
| 7 | Création de la salle de jeu | PASS | 201, `idSalle=1`. |
| 8 | Ajout de la salle au parcours (étape) | PASS | 201, `idEtape=1`. |
| 9 | Création du groupe (cours + parcours) | PASS | 201, `idGroupe=1`. |
| 10 | Création du compte étudiant par l'admin | PASS | 201, `idUtilisateur=2`. |
| 11 | Affectation de l'étudiant au groupe | PASS | 201, appartenance `ACTIF`. |
| 12 | Publication du cours | PASS | 200, `PUBLIE`. |
| 13 | Création du test de positionnement + question (statut brouillon demandé) | **PARTIAL** | 201, `idTest=1`, question=1, **statut persisté=`PUBLIE`** au lieu de `BROUILLON`. |
| 14 | Connexion étudiant et consultation/soumission du positionnement | PASS | Login OK, test accessible, submit 201, niveau `AVANCE`, `idRésultat=1`. |
| 15 | Tableau de bord étudiant | PASS | 200. |
| 16 | Accès cours/chapitre/leçon + téléchargement ressource | PASS | Tous 200 (liste, détail, chapitre, leçon, fichier PDF). |
| 17 | Parcours de jeu, personnage IA et choix | PASS | `mon-parcours` 200, personnage créé, choix 201. |
| 18 | Création défi QCM + question + indice + validation admin | PASS | Défi validé, question et indice créés. |
| 19 | Tentative étudiant : démarrage, indice, réponse, soumission | PASS | Start 200, indice 200, réponse 201, submit 200, `REUSSIE`, score 10. |
| 20 | Étoiles, XP, progression et résultats étudiant | PASS | Étoiles solde=9, endpoints XP/historique/progression/dashboard/score-evolution 200. |
| 21 | Chatbot RAG cours + compagnon IA | PASS | Chatbot 201+200 (sources=1), compagnon 201+200 (IA simulée). |
| 22 | Examen final : création, question, publication, passage étudiant | PASS | Examen créé/publié, start 200, submit 200, soumission=1. |
| 23 | Correction admin, publication note, résultat étudiant et statistiques admin | PASS | Correction/validation/publication OK, résultat étudiant 200, dashboard/stats/tentatives/résultats positionnement 200. |

\* L'étape 5 valide l'upload ; l'indexation n'est pas exécutée car le cours est en brouillon. Voir aussi `RAPPORT_TESTS_IA_RAG.md` (C8 : pas de réindexation automatique à la publication).

### 3.3 Portée et limites du scénario

- **Ce qu'il prouve** : le chemin nominal complet des contrôleurs/services/routes Laravel fonctionne en SQLite avec fake providers ; les réponses HTTP, statuts, transitions et principaux contrôles d'appartenance sont cohérents.
- **Ce qu'il ne prouve pas** :
  - l'exécution des triggers MySQL (`conversation_ia`, étoiles, contraintes de salles, etc.) ;
  - le rendu et les actions du frontend React ;
  - les appels réels Cloudflare/xAI ;
  - le streaming (absent) ;
  - les échecs de contrats déjà connus (`BROUILLON` étape 13, multi-cours, etc.).

---

## 4. Vérifications frontend

| Contrôle | Commande | Résultat |
|---|---|---|
| Typage TypeScript | `npx tsc -b` | **OK** (code de sortie 0) ; `tsconfig` non strict. |
| Lint | `npx oxlint` | **0 erreur, 103 avertissements**. |
| Build production | `npm run build` | **ÉCHEC** : `Error: Production VITE_API_URL must use HTTPS and cannot point to localhost.` |
| Build mode développement | `npx vite build --mode development` | **OK** ; bundle JS principal `1,861.73 kB`, avertissement chunk > 500 kB. |
| Scripts de tests | `npm run test:*` (`auth`, `courses`, `courses:api`, `challenges`, `student-dashboard`, `student-learning`, `escape-game`) | **OK** (code 0) mais **mock/offline only** : `MockAuthService`, adaptateur Axios contrôlé, services mock et fonctions pures ; aucune preuve contre l'API réelle. |

**Conclusion frontend :** la compilation TypeScript et le build de développement passent, mais le build de production est volontairement bloqué par la configuration HTTP/localhost actuelle. Les scripts de tests existants ne constituent pas des tests d'intégration réels ; ils ne doivent pas être comptés comme preuve fonctionnelle API/navigateur.

---

## 5. Vérifications Supabase (lecture seule)

| Vérification | Résultat | Preuve |
|---|---|---|
| Lien CLI projet | `linked: true` | `npx supabase projects list` / `npx supabase status` |
| Projet hébergé | `gqaovftkfqjbrsaneftw`, `ACTIVE_HEALTHY`, eu-west-2, Postgres 17.12.0.002 | CLI Supabase |
| Auth santé | HTTP 200, GoTrue v2.199.0 | `GET /auth/v1/health` |
| Storage | HTTP 200 avec clé secrète ; bucket `cours-pdf` préexiste, privé | API Storage |
| Utilisateurs Auth | `users: []` | API Admin Auth |
| Base hébergée | 0 table publique, pas de table `migrations` | inspection en lecture seule |
| `config diff` | Exactement 2 mises à jour prévues (`auth.site_url`, `auth.additional_redirect_urls`) | `npx supabase config diff` |
| Dry-run migration | 29 migrations + copie 50 tables validées dans un conteneur `postgres:17` jetable, supprimé ensuite | rapport de dry-run local |
| Écritures hébergées | **Aucune** | `config push` et `migrer-supabase.ps1` en attente d'accord explicite |

**Statut :** intégration Supabase hébergée **NON TESTÉE** en écriture ; prête à être testée après accord explicite (« OK config + migration »).

---

## 6. Ce qui est bloqué ou non testé

| Élément | Raison | Impact sur les conclusions |
|---|---|---|
| E2E navigateur réel (Apache/Vite/FastAPI) | Services 80/5173/8010 fermés pendant l'audit | Le parcours visuel/JS réel n'est pas prouvé ; les tests frontend sont mock-only. |
| Triggers MySQL réels | Tests PHPUnit sur SQLite `:memory:` uniquement | L'incohérence `conversation_ia` est statique ; elle devra être confirmée sur MySQL isolé. |
| Fournisseurs IA Cloudflare/xAI | Non appelés en réel pendant l'audit | Les tests IA Laravel restent des preuves de logique avec fakes. |
| Streaming | Absent du code et des routes | Échec confirmé par tests et live RAG 404. |
| Supabase hébergé en écriture | Accord explicite utilisateur requis | Aucune migration/config push exécutée. |
| Envoi réel d'emails reset password | Transport SMTP non testé | Seul le flux Notification::fake/backend est validé. |
| Google OAuth réel | URIs de redirection non enregistrées, secret à faire tourner | Flux réel non exploitable en production. |

---

## 7. Conclusion API et qualité

- **Backend nominal :** bon niveau de couverture et de robustesse sur le chemin nominal (631 tests verts, scénario 23 étapes 22 PASS + 1 PARTIEL). Les contrôles d'accès et de propriété sont largement testés.
- **Contrats non tenus :** 37 tests rouges concentrés sur 7 fonctionnalités bien identifiées ; ce ne sont pas des tests obsolètes isolés mais des écarts entre code, routes, modèles, services et attentes produit.
- **Qualité de livraison :** le build production frontend échoue, les tests frontend ne sont pas des tests d'intégration, et l'environnement réel (MySQL/navigateur/fournisseurs) reste à valider.
- **Prochaine étape recommandée :** corriger d'abord les P0 listés dans `FONCTIONNALITES_MANQUANTES.md`, ramener PHPUnit à 668/668 verts, ajouter un E2E navigateur/MySQL réel, puis reprendre la migration Supabase uniquement après accord explicite.
