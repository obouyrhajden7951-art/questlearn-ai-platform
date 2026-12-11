# Audit fonctionnel QuestLearn AI

**Date :** 10 décembre 2026  
**Mode :** audit statique et essais existants, sans accès ni écriture dans MySQL réel  
**Périmètre effectif :** code Laravel/React/FastAPI, routes Laravel, scripts de tests frontend, tentative de tests PHPUnit et FastAPI.

## 1. Résumé exécutif

Le dépôt contient une application pédagogique riche : authentification Sanctum, administration des étudiants et groupes, cours/chapitres/leçons/ressources, parcours et progression, défis/escape game, examens, gamification, analyses IA et assistant RAG. Laravel déclare 241 routes API. Le frontend React expose des pages ADMIN et ETUDIANT correspondantes.

La preuve d’intégration reste insuffisante pour un pilote réel. Les 7 scripts de tests frontend terminent avec succès (101 assertions/scénarios annoncés par les scripts), mais la plupart utilisent des services mock; le test « API cours » utilise un adaptateur HTTP contrôlé et précise qu’il n’appelle pas Laravel. PHPUnit 11 ne démarre pas : il échoue à ouvrir `vendor/autoload.php` en tant que bootstrap, bien que le fichier existe. La suite FastAPI a été lancée, mais n’a pas terminé dans la fenêtre d’observation (elle reste bloquée après sept tests); aucune conclusion PASS n’en est tirée. Aucune requête n’a été envoyée aux services réels et aucune base n’a été modifiée.

**Synthèse des 24 lignes de fonctionnalités ci-dessous :** PASS 0, PARTIAL 16, FAIL 3, NOT IMPLEMENTED 1, NOT TESTED 4. PASS = fonctionnement réel démontré de bout en bout; les succès des tests mock sont rapportés comme couverture de comportement simulé et ne suffisent pas à qualifier la fonctionnalité réelle de PASS.

**Avis pilote :** plateforme **partiellement prête**. Éviter un pilote où les étudiants ou administrateurs doivent se fier aux écrans d’administration, aux données de progression ou aux résultats comme données réelles avant validation de la configuration API et des raccordements signalés.

## 2. Cartographie et tableau détaillé

| Module | Fonctionnalité | Frontend | Backend | Test / preuve | Statut | Priorité |
|---|---|---|---|---|---|---|
| Authentification | Connexion / déconnexion | Pages et adaptateurs Sanctum/mock | `POST /api/auth/login`, `logout`, `GET /me`; Sanctum et compte actif | 6 scénarios auth réussis, mais sur service simulé | PARTIAL | HIGH |
| Authentification | Inscription | Formulaire React | `POST /api/auth/register` | Route et formulaire présents; aucun test backend exécutable | PARTIAL | MEDIUM |
| Authentification | Réinitialisation du mot de passe | Page présente, procédure simulée en mode dev | Aucune route de reset dans `routes/api.php` | Le test indique explicitement « simulation » | NOT IMPLEMENTED | MEDIUM |
| Sécurité | Rôles ADMIN/ETUDIANT et routes protégées | `AuthGuard`, `RoleGuard` | Middleware `auth:sanctum`, `active`, `role:*` | Routes répertoriées (241); tests PHPUnit non exécutés | PARTIAL | HIGH |
| Sécurité | Expiration/invalidation et compte inactif | Intercepteur 401 efface le stockage local | Middleware `EnsureAccountIsActive`; Sanctum | Comportement backend non exécuté; pas de test E2E réel | NOT TESTED | HIGH |
| Utilisateurs | Consultation, création, édition, désactivation depuis l’admin | `AdminStudentsView` montre `MOCK_USERS_LIST`; boutons sans action | CRUD étudiant présent dans routes/contrôleurs admin | Lecture statique : écran non relié aux endpoints | FAIL | HIGH |
| Groupes | Affectations et changements de groupe | Écran admin présent; liaison réelle non démontrée | Routes CRUD groupe et affectation/retrait/changement | Pas de test frontend/backend intégré achevé | PARTIAL | HIGH |
| Cours | CRUD, publication/archivage | Pages admin; service API et mock coexistent | CRUD cours et publication/archivage | 18 tests réussis sur `MockCourseService`; API contrôlée séparément (15 contrôles), sans serveur Laravel | PARTIAL | HIGH |
| Contenu | Chapitres, leçons, objectifs, ressources admin | Pages exposées dans le routeur React | Routes/contrôleurs CRUD présents | Tests cours mock; pas d’échange backend prouvé | PARTIAL | HIGH |
| Contenu | Catalogue et accès étudiant | Pages cours, chapitre, leçon; service API avec fallback mock | Endpoints étudiant cours/chapitres/leçons | Tests apprentissage 14/14 contre `MockLearningService` | PARTIAL | HIGH |
| Contenu | Formats et téléchargement | Le lecteur de leçon et cartes ressources sont présents | Téléchargement authentifié; extraction RAG PDF/TXT | Extracteur RAG accepte PDF et TXT; vidéo/document bureautique non indexés. Lecture en ligne réelle non testée | PARTIAL | MEDIUM |
| Progression | Marquer une leçon terminée | `StudentLearningService.markLessonCompleted` appelle uniquement le mock | Routes progression et service métier présents | Aucune requête API dans la méthode frontend | FAIL | HIGH |
| Progression | Pourcentages, reprise et tableaux de bord | Plusieurs vues étudiant; dashboard admin est mock | Endpoints dashboard/progression/statistiques | Tests dashboard/apprentissage réussis avec données simulées | PARTIAL | HIGH |
| Évaluations | Examens et soumissions | Vue admin et résultats étudiant | Routes étudiant exams/start/submit et routes admin | Tests PHPUnit `StudentExamTest` présents, non exécutables dans l’environnement | PARTIAL | HIGH |
| Défis | Création, validation et tentatives | Écrans admin/étudiant | Routes admin/étudiant, tentatives, corrections | 20 tests défis réussis sur mock admin; résultats réels non vérifiés | PARTIAL | HIGH |
| Escape game | Salles, missions et déblocage | Pages monde/salle/mission | Routes jeu, salle, parcours, défis | 15 tests réussis sur `MockGameService` | PARTIAL | HIGH |
| Gamification | Indices, étoiles, XP, badges | Services et pages récompenses | Routes étudiant étoiles, progression, XP, badges | Tests backend présents mais impossibles à exécuter; mock frontend | PARTIAL | MEDIUM |
| Assistant IA | Chat de cours RAG | Page et client React strict, sans réponse fictive | Route Laravel, client FastAPI; routes `/v1/health`, `/v1/chat`, `/v1/documents` présentes | Le code filtre cours et groupes; disponibilité Ollama/Chroma et appels réels non testés | PARTIAL | HIGH |
| Assistant IA | Compagnon de jeu et conversations | Page/service étudiant présent | Routes companion-chat et historique | Tests backend présents pour compagnon; non exécutés | NOT TESTED | MEDIUM |
| RAG | Indexation des cours et ressources | Pas d’écran d’indexation requis | Commande `questlearn:rag-index`, extraction ciblée; endpoints FastAPI protégés | Commande inspectée uniquement, non lancée (elle écrit dans Chroma); pytest non terminé | NOT TESTED | HIGH |
| IA admin | Analyses et détection des difficultés | Page d’analyse reliée à API avec fallback mock | Endpoints analyses/difficultés, fournisseurs IA et mock | Tests backend dédiés présents; pas de preuve runtime | PARTIAL | MEDIUM |
| Tableau admin | Statistiques, activités et risques | `AdminDashboardPage` appelle directement `MockDashboardService` et affiche un avertissement démo | `GET /api/admin/dashboard` et statistiques | Démonstration frontend, sans requête API | FAIL | HIGH |
| Interface | Routes et accès aux pages principales | Routes React configurées pour ADMIN/ETUDIANT et assistant | API correspondante pour plusieurs modules | Inspection du routeur; aucun parcours navigateur authentifié E2E | PARTIAL | MEDIUM |
| Tests automatisés | Suite Laravel, FastAPI, frontend | 7 scripts frontend | PHPUnit 11 et tests FastAPI présents | Frontend 101/101 contrôles rapportés; PHPUnit bootstrap échoue; pytest interrompu après attente prolongée | NOT TESTED | HIGH |

## 3. Problèmes identifiés

### P1 — Écrans d’étudiants administrables non reliés (HIGH)

- **Fichiers :** `frontend/src/features/admin/views/AdminStudentsView.tsx`, `frontend/src/mocks/data/users.mock.ts`.
- **Composant :** `/admin/students`.
- **Cause :** données extraites de `MOCK_USERS_LIST`; boutons Ajouter, Modifier et Suspendre n’ont pas de gestionnaire `onClick` ni de formulaire. L’API backend fournit pourtant des routes étudiant admin.
- **Reproduction :** ouvrir `/admin/students`, filtrer la liste puis cliquer sur Ajouter/Modifier/Suspendre.
- **Attendu :** lecture/création/modification/désactivation via l’API avec retour d’erreur clair.
- **Observé :** liste fictive; les boutons ne déclenchent aucune action.

### P2 — Progression d’une leçon uniquement locale (HIGH)

- **Fichier :** `frontend/src/modules/student/learning/services/StudentLearningService.ts`, méthode `markLessonCompleted`.
- **Route/composant :** lecteur `/student/lessons/:id`; backend expose des endpoints de progression.
- **Cause :** la méthode appelle `mockLearningService.markLessonCompleted` sans `apiClient`.
- **Reproduction :** terminer une leçon puis recharger ou consulter la progression depuis une autre session.
- **Attendu :** progression persistée et visible au tableau de bord.
- **Observé :** seul l’état du mock est mis à jour; persistance backend non déclenchée.

### P3 — Tableau de bord administrateur en mode démonstration (HIGH)

- **Fichier :** `frontend/src/features/admin/dashboard/pages/AdminDashboardPage.tsx`.
- **Route/composant :** `/admin/dashboard`.
- **Cause :** `fetchData` appelle `mockDashboardService.getDashboardData()`; texte de la page annonce que toutes les statistiques sont simulées.
- **Reproduction :** ouvrir ou rafraîchir le dashboard.
- **Attendu :** statistiques d’étudiants, activités et progression provenant de `/api/admin/dashboard`.
- **Observé :** données de démonstration et aucune requête API.

### P4 — Réinitialisation du mot de passe simulée (MEDIUM)

- **Fichiers :** `frontend/src/features/auth/ForgotPasswordPage.tsx`, `frontend/src/services/auth.service.ts`, `routes/api.php`.
- **Cause :** aucune route backend de demande/réinitialisation de mot de passe; le test frontend valide une simulation de développement.
- **Reproduction :** soumettre un email sur `/forgot-password`.
- **Attendu :** envoi réel d’un lien/code et procédure de réinitialisation sécurisée.
- **Observé :** message de simulation, sans flux serveur correspondant.

### P5 — Commutation mock activée par défaut (HIGH pour un pilote)

- **Fichier :** `frontend/src/lib/constants.ts`, `USE_MOCK_DATA: env.VITE_USE_MOCK_DATA !== 'false'`.
- **Cause :** le mode mock s’active par défaut si la variable n’est pas explicitement définie à `false`; plusieurs écrans utilisent leurs mocks directement, indépendamment de cette bascule.
- **Reproduction :** lancer le frontend sans `VITE_USE_MOCK_DATA=false`, ouvrir les parcours et vérifier l’indicateur « Mock Engine Actif ».
- **Attendu :** configuration explicite et visible des données réelles avant un pilote.
- **Observé :** bascule mock par défaut et écrans toujours mockés même si une API existe.

### P6 — Tests backend non exécutables dans cet environnement (HIGH pour la confiance de release)

- **Fichiers :** `phpunit.xml`, `vendor/autoload.php`, `rag_service/tests/`.
- **Cause :** PHPUnit 11 signale `Cannot open bootstrap script "...\vendor/autoload.php"`; le fichier existe mais n’est pas accepté par le lancement courant. La suite FastAPI est restée sans progression au-delà de sept tests, y compris en excluant les deux suites d’intégration Chroma/Ollama.
- **Reproduction :** `php vendor\bin\phpunit --do-not-cache-result`; puis dans `rag_service`, `python3 -m pytest -q -p no:cacheprovider`.
- **Attendu :** résultats complets des tests sur SQLite mémoire et doubles RAG.
- **Observé :** PHPUnit s’arrête au bootstrap; pytest ne se termine pas dans la durée observée. Il faut diagnostiquer l’environnement d’exécution avant de pouvoir valider les tests métier.

## 4. Fonctionnalités opérationnelles confirmées

- Les routes API Laravel se chargent et listent 241 routes sans connexion à MySQL.
- Le routeur React contient des routes protégées par rôle pour les espaces ADMIN et ETUDIANT.
- Les scripts frontend existants terminent : auth 6/6, cours mock 18/18, adaptateur API cours 15 contrôles, défis mock 20/20, dashboard étudiant mock 13/13, apprentissage mock 14/14, escape game mock 15/15.
- Le code FastAPI définit et protège `/v1/health`, `/v1/chat`, les opérations `/v1/documents`; le chat refuse un périmètre cours vide et filtre les sources par cours et groupe avant réponse. Ceci est une confirmation par inspection de code, non un test de service en fonctionnement.
- Laravel possède une commande ciblée d’indexation `questlearn:rag-index` et un extracteur texte PDF/TXT. La commande n’a pas été exécutée car elle écrit dans l’index vectoriel.

## 5. Fonctionnalités partiellement opérationnelles

L’authentification, les cours, les groupes, les défis, les salles, les examens, la progression, la gamification et les assistants ont des pages/routes/services ou des tests, mais aucune chaîne complète React → Laravel → base isolée n’a été confirmée. Les tests frontend principaux opèrent sur des mocks. Pour les ressources, le support réellement établi dans l’extracteur RAG est PDF et TXT; les formats VIDEO, IMAGE et DOCUMENT apparaissent dans les données mock ou les modèles, mais leur ingestion RAG n’est pas prise en charge par l’extracteur consulté.

## 6. Fonctionnalités absentes et non testées

- **Absente du backend API audité :** réinitialisation du mot de passe; seul un scénario simulé est visible dans le frontend.
- **Non reliée à l’API dans l’interface :** gestion des étudiants sur `AdminStudentsView`, dashboard administrateur, persistance de complétion des leçons.
- **Non testées :** disponibilité effective de MySQL, Ollama (`llama3.2:3b`, `bge-m3`), ChromaDB, stockage des fichiers et communications Laravel–FastAPI. Aucun endpoint de service n’a été appelé dans cet audit.
- **Non validées par exécution :** suites PHPUnit et FastAPI complètes; scénarios navigateur ADMIN/ETUDIANT et permissions sur données isolées.

## 7. Plan de correction proposé (sans implémentation)

1. **HIGH —** établir un environnement de test fonctionnel : réparer/clarifier le bootstrap PHPUnit, identifier le blocage pytest et lancer toutes les suites avec services simulés/SQLite mémoire.
2. **HIGH —** remplacer `AdminStudentsView` et `AdminDashboardPage` par les services API existants; relier les actions aux endpoints et distinguer visuellement les données de démonstration.
3. **HIGH —** implémenter la persistance API de l’état de leçon terminée et vérifier le calcul de progression dans un test d’intégration isolé.
4. **HIGH —** fixer la configuration déployée du frontend avec `VITE_USE_MOCK_DATA=false` et vérifier chaque service qui conserve un mock/fallback silencieux.
5. **HIGH —** exécuter des contrôles de bout en bout sur authentification, permissions de cours/groupe, défis, examens et conversations RAG, avec fixtures temporaires uniquement.
6. **MEDIUM —** décider si la réinitialisation du mot de passe est dans le périmètre; si oui, réaliser le flux serveur mail/token au lieu de la simulation.
7. **MEDIUM —** documenter les formats pédagogiques supportés et tester le téléchargement/affichage PDF, vidéo et documents en fonction des capacités réellement implémentées.
8. **HIGH —** vérifier la santé Ollama/Chroma et l’indexation sur une instance de test dédiée avant d’exposer le chatbot à un groupe étudiant.

## 8. Conclusion

QuestLearn AI est **partiellement prête** pour un pilote. Les modules et parcours sont largement présents, et les tests frontend mock donnent une couverture utile des comportements d’interface simulés. Cependant, plusieurs vues importantes n’utilisent pas l’API, l’enregistrement de progression est uniquement local dans le service frontend observé, les tests Laravel/FastAPI n’ont pas abouti et la disponibilité du RAG n’a pas été vérifiée. Un pilote avec un petit groupe ne devrait commencer qu’après validation des raccordements réels et des permissions dans un environnement isolé, puis confirmation que le frontend n’affiche pas de données mock comme des résultats étudiants réels.

---

**Sécurité et limites :** aucune migration, seed, commande d’indexation, mutation MySQL, modification de `.env`, modification de code existant ou requête d’écriture vers l’application n’a été effectuée. Le seul fichier créé par cet audit est le présent rapport.
