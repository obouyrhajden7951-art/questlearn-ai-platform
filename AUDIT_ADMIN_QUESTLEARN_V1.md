# Audit Phase 1 — Administration QuestLearn AI (lecture seule)

Date : 2026-12-10 · Aucun fichier modifié pendant cet audit. Vérifié dans le code réel
(routes, contrôleurs, services, modèles, migrations, Form Requests, composants React, services frontend).

## 1. Vue d'ensemble

- **Backend admin très complet** : 25 contrôleurs `Api\Admin`, ~110 routes sous `/api/admin`
  (`auth:sanctum` + `active` + `role:ADMIN`), Form Requests systématiques, **aucune Policy** (l'autorisation
  repose sur le middleware de rôle + les contrôles métier dans les services).
- **19 fichiers de tests** `tests/Feature/Admin/*` (cours, chapitres, leçons, ressources, étudiants,
  groupes, positionnement, dashboard, examens, défis, parcours, salles, personnages, IA…) — verts dans la suite 548/548.
- **Frontend admin inégal** : cours et dashboard réels ; étudiants, groupes, statistiques, chapitres, examens
  encore **codés en dur** ; positionnement et notifications **sans aucune interface** ;
  défis/analyse IA branchés API mais avec **fallback mock inconditionnel** en cas d'erreur.
- **Historique** : table + service existants, mais seules les actions étudiant (connexion, lecture, tentatives)
  et la publication d'examen y écrivent. Aucune action d'administration courante n'est tracée.

## 2. Matrice par fonctionnalité

| Fonctionnalité | Backend | Frontend | API disponible | Données UI | Tests | Manquant / correction |
|---|---|---|---|---|---|---|
| **Étudiants — liste/recherche/filtre** | `EtudiantService::getEtudiants` (search nom/prénom/email, filtre statut 0/1, pagination) | `AdminStudentsView` | `GET /admin/etudiants` | **Mock** (`MOCK_USERS_LIST`) | `AdminEtudiantTest` | Brancher la vue (recherche, filtre statut + groupe via `/admin/statistics/students`) |
| **Étudiants — créer/profil/modifier** | `store/show/update` complets | idem (aucun formulaire) | `POST/GET/PUT /admin/etudiants` | Mock | `AdminEtudiantTest` | Formulaire + fiche profil (groupe, historique via `activity-history?idEtudiant=`) |
| **Statut compte (actif/inactif)** | `PATCH /{id}/statut` (booléen, `UpdateStatutEtudiantRequest`) | aucun | Oui | — | Oui | Bouton activer/désactiver dans la vue |
| **Validation compte « demande d'inscription »** | **Inexistant** : `register` force `statutUtilisateur=1`, rôle ETUDIANT | — | — | — | `RegisterTest` | **Ne pas inventer de statut** : documenter que l'inscription vaut activation ; la validation admin = création de compte par l'admin (`POST /admin/etudiants`, actif par défaut) |
| **Changement de groupe** | `POST /{id}/changer-groupe` (`GroupeService`, historique d'appartenance conservé) | aucun | Oui | — | Oui | Sélecteur de groupe dans la fiche étudiant |
| **Groupes — CRUD + affectations** | `GroupeController`/`GroupeService` complets (créer, modifier, affecter, retirer, changer ; unicité d'appartenance active) | `AdminGroupsView` | `GET/POST/PUT /admin/groupes`, `/{id}/etudiants` | **Codé en dur** (tableau inline, boutons morts) | `AdminGroupeTest` | Réécrire la vue sur l'API (liste, membres via `show`, ajout/retrait) |
| **Cours — CRUD + publier/archiver** | `CoursController` complet ; statut `BROUILLON/PUBLIE/ARCHIVE` | `CoursesListPage`, `CourseFormPage`, `CourseDetailPage` via `courseApi` | `/admin/cours/**` | **Réelles** | `AdminCoursTest` | OK. **Catégorie absente du schéma** (aucune colonne `categorie` sur `cours`) |
| **Chapitres/leçons/objectifs** | CRUD complets imbriqués | via `CourseDetailPage` (`courseApi`) ; page `/admin/chapters` décorative codée en dur | `/admin/cours/{id}/chapitres`, `/admin/chapitres/{id}/lecons`… | Réelles (détail cours) / codées en dur (page chapitres) | `AdminChapitreTest`, `AdminLeconTest`, `AdminObjectifTest` | Supprimer ou rediriger la page chapitres décorative vers le détail cours réel |
| **Ressources PDF/fichiers** | `StoreRessourceRequest` : fichier **obligatoire**, `mimes` selon type (PDF strict), taille `config/pedagogie.php` (`RESSOURCE_MAX_FILE_SIZE_KB`, 20 Mo défaut) ; stockage disque **privé** (`local`, `storage/app/private`), nom hashé Laravel ; téléchargement contrôlé admin/étudiant | `ResourcesPage` via `courseApi` (upload `multipart`, download blob en accès direct) | `POST /admin/lecons/{id}/ressources`, `GET /admin/ressources/{id}/fichier` | Réelles | `AdminRessourceTest`, `RessourceStorageTest` | Prévisualisation PDF : le backend force `Content-Disposition: attachment` (pas d'`inline`) → à ajouter pour l'aperçu |
| **Vidéos externes** | **Absent** : type `VIDEO` = fichier vidéo hébergé obligatoire (mp4/mov/avi/webm/mkv) | aucun | — | — | — | **Phase 5** : colonne URL externe dédiée + validation domaines (voir plan) — `cheminFichier` ne peut pas porter une URL sans casser le téléchargement |
| **Liaison RAG des PDF** | `RagCourseIndexingService::syncCourse` complet (extraction texte, upsert, suppression des docs périmés, cours non publiés purgés, erreurs collectées) ; commande `questlearn:rag-index [--course=]` | aucun bouton/statut | **Aucun endpoint HTTP** | — | `RagCourseIndexingTest`, `RagServiceClientTest` | Endpoint admin de réindexation + bouton UI + remontée d'erreurs ; aucun hooks upload (volontairement manuel) |
| **Tests de positionnement — gestion** | `AdminPositionnementController` CRUD complet + questions/options (types `QCM/TEXTE/AUTRE`, barème/question, `baremeTotal()` calculé) ; suppression bloquée si résultats | **Aucune page** (0 occurrence `positioning` côté admin) | `/admin/positioning-tests/**` complet | — | `AdminPositionnementTest` | **Page admin à créer** (tests, questions, résultats). **Publier/désactiver absent** : aucune colonne de statut sur `test_positionnement` (visible dès création pour le groupe) |
| **Passage étudiant + résultat** | `StudentPositionnementController` complet (test du groupe, submit corrigé serveur, niveaux par seuils %) | **Aucune page étudiant** | `/etudiant/positioning-test/**` | — | `StudentPositionnementTest` | **Page étudiant à créer** (passage + consultation du résultat) |
| **Diagnostic + validation admin** | Score + `niveauEstime` (DEBUTANT/INTERMEDIAIRE/AVANCE) + réponses détaillées consultables (`studentResult`) | aucune | Lecture seule | — | `StudentPositionnementTest` | **Validation admin absente** : aucun champ commentaire/validateur/date/statut sur `resultat_positionnement` ; notions non rattachées aux questions → diagnostic limité au score/%/niveau + détail par question (à afficher avec prudence) |
| **Défis — création/validation** | `DefiController` complet (CRUD, valider/refuser, retirer/restaurer, génération IA) | `ChallengesListPage` etc. via `ChallengeService` | `/admin/defis/**` | Réelles **avec fallback mock inconditionnel** en cas d'erreur | Nombreux | Conditionner le fallback à `isMockEnabled()` (même pattern que le parcours étudiant) |
| **Tentatives admin** | `AdminTentativeController` (liste/détail scopés aux cours de l'admin) | `ChallengeAttemptsPage` via service API + fallback mock | `/admin/tentatives` | Réelles/mock fallback | `TentativeCorrectionTest`… | Idem conditionnement mock |
| **Notifications 3 échecs + décisions** | `NotificationAdminController` (liste, détail, lu, décision) + `NotificationService` (anti-doublon) | **Aucune page** (la page validation défis mocke des « soumissions de groupe » sans équivalent backend) | `/admin/notifications`, `POST /admin/decisions` | — | `GamificationProgressionTest` | **Page notifications/décisions à créer** ; purger le concept mocké de soumissions de groupe sans backend |
| **Examens finaux** | Phase 11 complète (CRUD, questions, correction IA + validation humaine + publication) | `AdminExamsView` **codé en dur** | `/admin/exams/**` complet | Codées en dur | `AdminExamTest` | Brancher la liste réelle ou retirer la page décorative (V1 : liste + lien, édition déjà couverte par l'API) |
| **Dashboard admin** | `AdminDashboardController` + `AdminStatisticsService` (global, groupes, étudiant, défis) | `AdminDashboardPage` réelle (corrigée mission précédente) | `/admin/dashboard`, `/admin/statistics/*` | Réelles | `AdminDashboardTest` | « Étudiants à risque » toujours vide : aucun calcul backend (à construire depuis échecs/difficultés/inactivité réels) |
| **Statistiques page** | Endpoints existants ci-dessus | `AdminStatisticsView` valeurs **codées en dur** (84.6 %…) | Oui | Codées en dur | `AdminDashboardTest` | Brancher sur `/admin/statistics/global|groups|challenges` |
| **Analyse IA admin** | `AIAnalysisController` + difficultés/maîtrise (`AdminAIDifficultyController`) | `AdminAiAnalysisPage` via service API **avec fallback mock inconditionnel** (+ option « forcer mock » dans l'UI) | `/admin/ai/**` | Réelles/mock fallback | `AIAnalysisTest` | Conditionner les fallbacks ; retirer l'option force-mock en mode réel |
| **Parcours / salles / personnages** | CRUD complets (Phase 4) | **Aucune page** | `/admin/parcours`, `/admin/salles-jeu`, `/admin/personnages-ia` | — | `AdminParcoursTest`, `AdminSalleTest`, `AdminPersonnageIATest` | Pages minimales ou différer explicitement (le parcours se monte aujourd'hui via API/seed) |
| **Historique / audit admin** | Table `historique_activite` (vue admin avec filtres groupe/date/type) ; écritures : étudiant uniquement + publication d'examen | Dashboard admin (activités récentes) | `GET /admin/activity-history[/{id}]` | Réelles (étudiant) | `AdminDashboardTest` | **Actions admin non tracées** (cours, documents, tests, groupes, statut, décisions) → brancher `HistoriqueActiviteService` (méthode `decisionAdmin` existante mais non appelée ; ajouter une méthode d'action générique) |

## 3. Schéma réel (vérifié — aucune table à créer avant ces constats)

- `utilisateur.statutUtilisateur` : booléen 0/1 uniquement. Pas d'état « en attente ».
- `cours` : `idUtilisateurCreateur, titreCours, descriptionCours, dateCreationCours, statutCours`. **Pas de catégorie.**
- `groupe` : `idCours` + `idParcours` tous deux obligatoires → la cohérence cours/groupe/parcours est structurelle.
- `ressource` : `typeRessource ∈ {PDF, VIDEO, IMAGE, SCHEMA, AUTRE}`, `cheminFichier` = chemin interne du disque privé. **Pas de colonne URL.**
- `test_positionnement` : pas de statut de publication. `resultat_positionnement` : `score, niveauEstime, datePassage` uniquement — **aucun champ de validation admin**.
- `question_test` : pas de lien notion ; le diagnostic par notion ne peut pas être dérivé du seul test.
- `historique_activite` : colonnes `idEtudiant`, `idAdministrateur`, type, description, données JSON, salle/tentative — **suffisant pour l'audit admin sans nouvelle table**.

## 4. Sécurité des uploads (existant)

MIME réel vérifié par Laravel (`mimes` = type détecté, pas seulement l'extension), taille max configurable
(`RESSOURCE_MAX_FILE_SIZE_KB`), noms de fichiers hachés par `store()`, disque privé par défaut (`local`),
téléchargement uniquement via endpoints authentifiés avec contrôle de rôle/groupe, suppression du fichier
physique en cascade. Points d'attention : le type `AUTRE` accepte zip/docx/xlsx sans restriction MIME dédiée ;
pas d'en-têtes `nosniff`/disposition inline maîtrisée ; aucun scan antivirus (hors périmètre V1 raisonnable).

## 5. Synthèse des écarts par phase de la mission

- **Phase 2 (étudiants)** : backend complet, frontend à brancher (vue mockée). Validation compte = création admin + statut booléen ; pas de workflow « demande » à inventer.
- **Phase 3 (positionnement/diagnostic)** : backend gestion + passage complets ; **UI admin et UI étudiant absentes** ; publication/désactivation et validation de diagnostic **non implémentées** (champs manquants).
- **Phase 4 (cours/PDF/RAG)** : cours et PDF réels et sécurisés ; aperçu PDF à ajouter (inline) ; RAG indexable uniquement en CLI → endpoint + bouton ; catégorie de cours absente du schéma.
- **Phase 5 (vidéos externes)** : **absent** — nécessite une colonne dédiée + validation de domaines + rendu iframe maîtrisé.
- **Phase 6 (groupes)** : backend complet, frontend codé en dur à réécrire sur l'API.
- **Phase 7 (supervision)** : dashboard réel ; page statistiques codée en dur ; étudiants à risque non calculés ; fiche étudiant complète à assembler depuis les endpoints existants.
- **Phase 8 (audit admin)** : consultation réelle ; écriture des actions admin manquante (service prêt).
- **Phases 9–10** : couverture de tests backend déjà large ; manquent les tests des nouvelles surfaces (validation diagnostic, vidéo externe, RAG endpoint, pagination UI) + E2E navigateur admin sur base isolée.
- **Partie C (production)** : non entamée (à traiter après validation admin, avec audit dédié `AUDIT_PRODUCTION_QUESTLEARN_V1.md`).
