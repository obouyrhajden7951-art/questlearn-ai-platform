# Rapport d’implémentation V1 — QuestLearn AI (13 décembre 2026)

## Résultats de tests

| Suite | Résultat |
|---|---|
| PHPUnit complète | **649/649 OK** (2376 assertions) |
| Python (rag_service) | **82 passed, 1 skipped** |
| Build frontend | ✅ OK |
| E2E `ParcoursSalleCompletE2ETest` | ✅ upload PDF → indexation → leçon paginée → positionnement → salle verrouillée → défis → déblocage |

## 1. Cloudflare Workers AI (backend uniquement)

- Service unique `CloudflareAIClient::generateJSON(prompt, schéma)` : décodage JSON tolérant (clôtures ```), validation par `JsonSchemaValidator` (sous-ensemble JSON Schema), **1 retry** sur JSON invalide/schéma non respecté/erreurs transitoires, **aucun retry** sur config/auth/requête invalide.
- Variables `CF_API_TOKEN` / `CF_ACCOUNT_ID` prioritaires dans `config/services.php` (repli `CLOUDFLARE_*` conservé), documentées dans `.env.example`.
- Migrés vers `generateJSON` : génération de questions de positionnement, chapitres depuis PDF (par tranche), défis de salle. L’ancien générateur Gemini (`AiDefiGeneratorService`) reste disponible mais n’est plus le chemin principal.
- ✅ **Résolu le 13/12** : un token scopé « Workers AI » (politique exacte fournie) a été créé via l’API Cloudflare (ancien token maître `questLern`, permission API Tokens Write) et stocké dans `CF_API_TOKEN` (`.env`, jamais affiché). Le modèle par défaut DeepSeek v4 étant indisponible sur le plan Free (403), la configuration bascule sur `@cf/meta/llama-3.2-3b-instruct` (vérifié : appel direct 200 en <1 s, endpoint Laravel de génération 200 avec questions réelles). Qualité variable (petit modèle gratuit) : la relecture admin des brouillons reste indispensable. ⚠️ Révoquer l’ancien token maître partagé en chat.

## 2. RAG

- `RagRetrievalService::retrieve(chapterId, query, k=5)` : point d’entrée unique (périmètre cours publié + groupes actifs), best-effort journalisé.
- Upload PDF **par chapitre** (`POST /admin/chapitres/{id}/ressources`) → extraction → indexation immédiate (corrigé : la garde de `syncResource` rejetait les ressources de chapitre) ; synchronisation complète idem.
- Chunking FastAPI aligné : `chunk_size=2000` / `chunk_overlap=200` (≈500/50 tokens), tests Python verts. Réindexation requise après déploiement (`questlearn:rag-index`).
- ⚠️ Écart assumé : les embeddings restent **Ollama `bge-m3` + Chroma** (architecture existante), pas Workers AI. Migrer les embeddings exigerait une réindexation complète et resterait incompatible avec l’index actuel ; `retrieve()` unifie l’accès en attendant.
- Générations branchées sur `retrieve()` : positionnement (sources renvoyées), leçon de chapitre, défis de salle (extraits injectés).

## 3. Leçons paginées

- Génération IA par chapitre (`POST /admin/chapitres/{id}/generate-lesson`, brouillon ou `save:true`) : JSON `{titreLecon, pages[{titre, sections, exemples, pointsCles, resume}]}` validé par schéma, contenu aplati conservé pour la recherche.
- Persistance : migration `000021` (`lecon.pagesLecon` JSON) — **en dépôt, non appliquée à la base principale** ; le code est gardé (`Schema::hasColumn`) pour fonctionner avant/après.
- Rendu étudiant : lecteur paginé existant complété du **mode clair/sombre**, progression, navigation page par page.
- Admin : bouton « Générer la leçon paginée (IA) » dans le gestionnaire de chapitres, prévisualisation puis enregistrement du brouillon relu (sans régénération).

## 4. Test de positionnement

- Génération IA enrichie du RAG du cours (`idChapitre`/`idCours` → sources citées dans la réponse).
- **Obligatoire** : `verifyCourseAccess` refuse l’accès tant qu’aucun test publié n’existe pour le groupe ou n’est terminé (message explicite) — aligné en fixtures de tests (16 tests corrigés).
- Interface plein écran (`fixed inset-0`) avec barre de progression ; résultat avec score, **niveau de départ** et **points faibles** (calculés des réponses incorrectes, affichés côté étudiant).

## 5. Salles et défis (5 types)

- 1 salle NIVEAU par chapitre (contrainte base existante), étapes de parcours ordonnées ; condition de passage inchangée et prouvée : salle terminée = tous les défis validés réussis → étape suivante débloquée (+ test final après les niveaux, bonus parcours). Réconciliation ajoutée : une étape créée après complétion est débloquée au chargement (test + preuve live antérieure).
- Génération multi-types par salle (`POST /admin/salles-jeu/{id}/generate-defis`) : **QCM, ÉNIGME, VRAI/Faux** (QCM 2 options), **OUVERTE** (TEXTE + critères, correction IA à la soumission), **VIDEO_INTERACTIVE** (URL requise, questions QCM), **LIAISON** (paires en configuration, scoring déterministe). Difficulté par défaut dérivée du niveau de salle (1–2 facile, 3 moyenne, 4–5 difficile — format prévu pour 5 salles).
- Moteur de tentative étendu : ÉNIGME/VIDEO acceptées en QCM, TEXTE accepté avec correction IA critériée à la soumission, ASSOCIATION corrigée par comparaison des paires ; garde « au moins une question jouable » adaptée par type.
- Rendu étudiant : textarea pour OUVERTE, sélecteurs de liaison, bloc vidéo pour VIDEO_INTERACTIVE.
- Défis générés persistés en base (A_VALIDER) = cache requis.

## 6. Suppression du statique

- `StudentGameService` : plus aucun fallback mock silencieux (erreurs propagées hors `VITE_USE_MOCK_DATA`) ; salle/companion lus via l’API réelle.
- `GameRoomNode` : suppression de l’image Unsplash codée en dur (dégradé local si pas d’image 3D).
- Supprimés (code mort, zéro import) : `features/admin/AdminDashboardPage.tsx` (dashboard 100 % mocké), `QuestionCard.tsx` legacy.
- Conservés mais strictement derrière `VITE_USE_MOCK_DATA` : services mock explicites (`MockLearningService`, `MockGameService`, `MockStudentChallengeService`) — aucun fallback automatique.
- Correctif `.env` (incident) : un bloc JSON collé aux lignes 46–65 rendait le parseur dotenv invalide (toute l’app en échec) ; fichier tronqué aux 45 premières lignes légitimes (variables préservées).

## 7. Tests ajoutés / corrigés

- `CloudflareGenerateJsonTest` (6) : retry JSON, retry schéma, abandon après 2 échecs, pas de retry sur auth, non-configuré.
- `ChapterLessonGenerationTest` (5) : brouillon, sauvegarde avec pages, sauvegarde de brouillon relu sans appel IA, 422 sans contenu, 403 étudiant.
- `PositionnementAiGenerationTest` (+1) : contexte RAG injecté et sources renvoyées.
- `SalleDefiGenerationTest` (5) : génération multi-types persistée, défi invalide écarté avec erreur, salle TEST_FINAL 422, non-configuré 503, 403 étudiant.
- `TentativeTypesTest` (4) : ÉNIGME acceptée, OUVERTE corrigée par IA (acceptée/refusée), LIAISON complète/incomplète.
- `ParcoursSalleCompletE2ETest` (1) : chaîne complète upload→index→leçon→positionnement→salle verrouillée→défis→déblocage.
- `AdminDefiTest` : test « une salle ne peut pas avoir deux défis » inversé (nouvelle règle multi-défis, migration 000020).
- 16 tests alignés sur le verrou positionnement (fixtures : test publié + résultat terminé).

## Ce qui échoue encore

| Point | État | Action |
|---|---|---|
| Générations Cloudflare réelles | ✅ Token scopé créé via API + modèle gratuit vérifié en réel (direct 200, endpoint Laravel 200) | Révoquer l’ancien token maître `questLern` partagé en chat |
| Embeddings Workers AI | Non migrés (Ollama bge-m3 conservé) | Chantier séparé + réindexation complète |
| Migrations 000021/000022 sur base principale | En dépôt, testées sur SQLite, **non appliquées** | Autoriser l’application sur `questlearn_ai` |
| Dépendance `change()` migration 000022 | Validée par la suite SQLite | À confirmer sur MariaDB à l’application |

## Fichiers modifiés / créés (cette campagne)

**Backend** : `config/services.php`, `.env.example`, `app/Services/AI/CloudflareAIClient.php`, `app/Services/AI/JsonSchemaValidator.php` (nouveau), `app/Services/AI/ChapterLessonGenerationService.php` (nouveau), `app/Services/AI/CourseChapterGenerationService.php`, `app/Services/AI/SalleDefiGenerationService.php`, `app/Services/Positionnement/PositionnementAiGenerationService.php`, `app/Services/Rag/RagRetrievalService.php` (nouveau), `app/Services/Rag/RagCourseIndexingService.php`, `app/Services/DefiService.php`, `app/Services/AiDefiGeneratorService.php`, `app/Services/TentativeService.php`, `app/Services/LeconService.php`, `app/Models/Lecon.php`, `app/Http/Controllers/Api/Admin/AdminPositionnementController.php`, `app/Http/Controllers/Api/Admin/ChapitreController.php`, `app/Http/Controllers/Api/Admin/SalleJeuController.php`, `app/Http/Controllers/Api/Admin/CourseChapterGenerationController.php` (nouveau), `app/Http/Resources/Etudiant/EtudiantLeconResource.php`, `app/Http/Resources/Admin/LeconResource.php`, `app/Http/Resources/Positionnement/ResultatPositionnementResource.php`, `app/Http/Resources/Etudiant/EtudiantDefiResource.php`, `routes/api.php`, `database/migrations/2026_01_01_000021_add_lesson_pages.php` (nouveau), `database/migrations/2026_01_01_000022_v1_rag_positioning_resources.php` (réparé : balise `<?php` manquante), `rag_service/app/core/config.py`.

**Frontend** : `features/admin/courses/services/courseApi.ts`, `features/admin/courses/components/ChapterManager.tsx`, `modules/student/learning/pages/LessonLearningPage.tsx`, `modules/student/learning/pages/StudentCourseDetailPage.tsx`, `modules/student/learning/pages/StudentChapterDetailPage.tsx`, `modules/student/learning/services/StudentLearningService.ts`, `modules/student/positioning/pages/StudentPositioningPage.tsx`, `modules/student/positioning/types/studentPositioning.types.ts`, `features/student/views/StudentChallengesView.tsx`, `modules/student/challenges/types/student-challenge.types.ts`, `modules/student/game/services/StudentGameService.ts`, `modules/student/game/components/GameRoomNode.tsx`, `index.css`. Supprimés : `features/admin/AdminDashboardPage.tsx`, `modules/student/challenges/components/QuestionCard.tsx`.

**Tests** : `tests/Unit/CloudflareGenerateJsonTest.php`, `tests/Feature/Admin/ChapterLessonGenerationTest.php`, `tests/Feature/Admin/SalleDefiGenerationTest.php`, `tests/Feature/Admin/PositionnementAiGenerationTest.php`, `tests/Feature/Admin/AdminDefiTest.php`, `tests/Feature/Etudiant/TentativeTypesTest.php`, `tests/Feature/Etudiant/ParcoursSalleCompletE2ETest.php`, `tests/Feature/Admin/AdminCoursImageCouvertureTest.php`, `tests/Feature/Etudiant/AIChatbotCompanionTest.php`, `tests/Feature/Etudiant/ChatbotStreamingTest.php`, `tests/Feature/Etudiant/StudentAccessSecurityTest.php`, `tests/Feature/Rag/ChatbotRagIntegrationTest.php`.
