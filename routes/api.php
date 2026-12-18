<?php

use App\Http\Controllers\Api\Admin\AdminAIDifficultyController;
use App\Http\Controllers\Api\Admin\AgentController;
use App\Http\Controllers\Api\Admin\AIAnalysisController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminExamController;
use App\Http\Controllers\Api\Admin\AdminExamCorrectionController;
use App\Http\Controllers\Api\Admin\AdminExamQuestionController;
use App\Http\Controllers\Api\Admin\AdminPositionnementController;
use App\Http\Controllers\Api\Admin\AdminTentativeController;
use App\Http\Controllers\Api\Admin\ChapitreController;
use App\Http\Controllers\Api\Admin\CoursController;
use App\Http\Controllers\Api\Admin\DefiController;
use App\Http\Controllers\Api\Admin\EtapeParcoursController;
use App\Http\Controllers\Api\Admin\EtudiantController;
use App\Http\Controllers\Api\Admin\GroupeController;
use App\Http\Controllers\Api\Admin\IndiceController;
use App\Http\Controllers\Api\Admin\LeconController;
use App\Http\Controllers\Api\Admin\NotificationAdminController;
use App\Http\Controllers\Api\Admin\ObjectifPedagogiqueController;
use App\Http\Controllers\Api\Admin\ParcoursController;
use App\Http\Controllers\Api\Admin\PersonnageIAController;
use App\Http\Controllers\Api\Admin\QuestionDefiController;
use App\Http\Controllers\Api\Admin\RessourceController;
use App\Http\Controllers\Api\Admin\SalleJeuController;
use App\Http\Controllers\Api\ActivityHistoryController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GamificationController;
use App\Http\Controllers\Api\Etudiant\ChatbotController;
use App\Http\Controllers\Api\Etudiant\CompanionController;
use App\Http\Controllers\Api\Etudiant\DifficultyMasteryController;
use App\Http\Controllers\Api\Etudiant\EtudiantCoursController;
use App\Http\Controllers\Api\Etudiant\EtudiantDefiController;
use App\Http\Controllers\Api\Etudiant\EtudiantEspaceController;
use App\Http\Controllers\Api\Etudiant\EtudiantJeuController;
use App\Http\Controllers\Api\Etudiant\HintController;
use App\Http\Controllers\Api\Etudiant\ProgressionController;
use App\Http\Controllers\Api\Etudiant\StarController;
use App\Http\Controllers\Api\Etudiant\StudentDashboardController;
use App\Http\Controllers\Api\Etudiant\StudentExamController;
use App\Http\Controllers\Api\Etudiant\StudentPositionnementController;
use App\Http\Controllers\Api\Etudiant\TentativeController;
use App\Http\Controllers\Api\UtilisateurController;
use App\Http\Controllers\Api\SimulationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| QuestLearn AI API Routes
|--------------------------------------------------------------------------
| Phase 1: Authentication & User Profile
| Phase 2: Students & Groups Management
| Phase 3: Pedagogical Management (Courses, Chapters, Lessons, Resources, Objectives)
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. Authentification Publique & Session
// =========================================================================
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [UtilisateurController::class, 'me']);
    });
});

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::get('/utilisateur/me', [UtilisateurController::class, 'me']);
});

// =========================================================================
// 2. Espace Administrateur (Rôle ADMIN)
// =========================================================================
Route::middleware(['auth:sanctum', 'active', 'role:ADMIN'])->prefix('admin')->group(function (): void {
    Route::prefix('simulations')->group(function (): void {
        Route::get('/', [SimulationController::class, 'index']);
        Route::get('/templates', [SimulationController::class, 'templates']);
        Route::get('/chapitres', [SimulationController::class, 'chapitres']);
        Route::post('/generate', [SimulationController::class, 'generate'])->middleware('throttle:5,1');
        Route::post('/suggest', [SimulationController::class, 'suggest'])->middleware('throttle:10,1');
        Route::post('/', [SimulationController::class, 'store']);
        Route::put('/{simulation}', [SimulationController::class, 'update'])->whereNumber('simulation');
        Route::get('/{simulation}', [SimulationController::class, 'show'])->whereNumber('simulation');
        Route::post('/{simulation}/approve', [SimulationController::class, 'approve'])->whereNumber('simulation');
        Route::post('/{simulation}/publish', [SimulationController::class, 'publish'])->whereNumber('simulation');
    });
    // --- Phase 2: Gestion des étudiants ---
    Route::prefix('etudiants')->group(function (): void {
        Route::post('/', [EtudiantController::class, 'store']);
        Route::get('/', [EtudiantController::class, 'index']);
        Route::get('/{id}', [EtudiantController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [EtudiantController::class, 'update'])->whereNumber('id');
        Route::patch('/{id}/statut', [EtudiantController::class, 'updateStatut'])->whereNumber('id');
        Route::post('/{id}/changer-groupe', [EtudiantController::class, 'changerGroupe'])->whereNumber('id');
    });

    // --- Phase 2: Gestion des groupes ---
    Route::prefix('groupes')->group(function (): void {
        Route::post('/', [GroupeController::class, 'store']);
        Route::get('/', [GroupeController::class, 'index']);
        Route::get('/{id}', [GroupeController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [GroupeController::class, 'update'])->whereNumber('id');

        Route::post('/{idGroupe}/etudiants', [GroupeController::class, 'affecterEtudiant'])->whereNumber('idGroupe');
        Route::delete('/{idGroupe}/etudiants/{idUtilisateur}', [GroupeController::class, 'retirerEtudiant'])
            ->whereNumber('idGroupe')
            ->whereNumber('idUtilisateur');
        Route::put('/{idGroupe}/etudiants/{idUtilisateur}', [GroupeController::class, 'changerEtudiantGroupe'])
            ->whereNumber('idGroupe')
            ->whereNumber('idUtilisateur');
    });

    // --- Phase 3: Gestion des cours ---
    Route::prefix('cours')->group(function (): void {
        Route::post('/', [CoursController::class, 'store']);
        Route::get('/', [CoursController::class, 'index']);
        Route::get('/{id}', [CoursController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [CoursController::class, 'update'])->whereNumber('id');
        Route::patch('/{id}/publier', [CoursController::class, 'publier'])->whereNumber('id');
        Route::patch('/{id}/archiver', [CoursController::class, 'archiver'])->whereNumber('id');

        // Chapitres imbriqués dans un cours
        Route::post('/{idCours}/chapitres', [ChapitreController::class, 'store'])->whereNumber('idCours');
        Route::get('/{idCours}/chapitres', [ChapitreController::class, 'index'])->whereNumber('idCours');
    });

    // --- Phase 3: Gestion des chapitres ---
    Route::prefix('chapitres')->group(function (): void {
        Route::get('/{id}', [ChapitreController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [ChapitreController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [ChapitreController::class, 'destroy'])->whereNumber('id');

        // Leçons et objectifs imbriqués dans un chapitre
        Route::post('/{idChapitre}/lecons', [LeconController::class, 'store'])->whereNumber('idChapitre');
        Route::get('/{idChapitre}/lecons', [LeconController::class, 'index'])->whereNumber('idChapitre');
        Route::post('/{idChapitre}/objectifs', [ObjectifPedagogiqueController::class, 'store'])->whereNumber('idChapitre');
        Route::get('/{idChapitre}/objectifs', [ObjectifPedagogiqueController::class, 'index'])->whereNumber('idChapitre');
    });

    // --- Phase 3: Gestion des leçons ---
    Route::prefix('lecons')->group(function (): void {
        Route::get('/{id}', [LeconController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [LeconController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [LeconController::class, 'destroy'])->whereNumber('id');

        // Ressources d'une leçon
        Route::post('/{idLecon}/ressources', [RessourceController::class, 'store'])->whereNumber('idLecon');
        Route::get('/{idLecon}/ressources', [RessourceController::class, 'index'])->whereNumber('idLecon');
    });

    // --- Phase 3: Gestion des ressources ---
    Route::prefix('ressources')->group(function (): void {
        Route::get('/{id}/fichier', [RessourceController::class, 'download'])->whereNumber('id');
        Route::put('/{id}', [RessourceController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [RessourceController::class, 'destroy'])->whereNumber('id');
    });

    // --- Phase 3: Objectifs pédagogiques ---
    Route::prefix('objectifs')->group(function (): void {
        Route::put('/{id}', [ObjectifPedagogiqueController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [ObjectifPedagogiqueController::class, 'destroy'])->whereNumber('id');
    });

    // --- Phase 4: Gestion des parcours pédagogiques & univers du jeu ---
    Route::prefix('parcours')->group(function (): void {
        Route::get('/', [ParcoursController::class, 'index']);
        Route::post('/', [ParcoursController::class, 'store']);
        Route::get('/{id}', [ParcoursController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [ParcoursController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [ParcoursController::class, 'destroy'])->whereNumber('id');

        // Étapes du parcours
        Route::post('/{parcoursId}/etapes', [EtapeParcoursController::class, 'store'])->whereNumber('parcoursId');
        Route::put('/{parcoursId}/etapes/{etapeId}', [EtapeParcoursController::class, 'updateOrdre'])
            ->whereNumber('parcoursId')
            ->whereNumber('etapeId');
        Route::delete('/{parcoursId}/etapes/{etapeId}', [EtapeParcoursController::class, 'destroy'])
            ->whereNumber('parcoursId')
            ->whereNumber('etapeId');
    });

    // --- Phase 4: Gestion des salles de jeu ---
    Route::prefix('salles-jeu')->group(function (): void {
        Route::get('/', [SalleJeuController::class, 'index']);
        Route::post('/', [SalleJeuController::class, 'store']);
        Route::get('/{id}', [SalleJeuController::class, 'show'])->whereNumber('id');
        Route::post('/{id}', [SalleJeuController::class, 'update'])->whereNumber('id'); // POST with files or PUT
        Route::put('/{id}', [SalleJeuController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [SalleJeuController::class, 'destroy'])->whereNumber('id');
    });

    // --- Phase 4: Gestion des personnages IA ---
    Route::prefix('personnages-ia')->group(function (): void {
        Route::get('/', [PersonnageIAController::class, 'index']);
        Route::post('/', [PersonnageIAController::class, 'store']);
        Route::get('/{id}', [PersonnageIAController::class, 'show'])->whereNumber('id');
        Route::post('/{id}', [PersonnageIAController::class, 'update'])->whereNumber('id');
        Route::put('/{id}', [PersonnageIAController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [PersonnageIAController::class, 'destroy'])->whereNumber('id');
    });

    // --- Phase 5: Création et Gestion des Défis ---
    Route::prefix('defis')->group(function (): void {
        Route::post('/generer', [DefiController::class, 'generate'])->name('admin.defis.generate');
        Route::get('/', [DefiController::class, 'index']);
        Route::post('/', [DefiController::class, 'store']);
        Route::get('/{id}', [DefiController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [DefiController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [DefiController::class, 'destroy'])->whereNumber('id');
        Route::patch('/{id}/retirer', [DefiController::class, 'retirer'])->whereNumber('id');
        Route::patch('/{id}/restaurer', [DefiController::class, 'restaurer'])->whereNumber('id');

        // Validation / Refus par l'administrateur
        Route::post('/{id}/valider', [DefiController::class, 'valider'])->whereNumber('id');
        Route::post('/{id}/refuser', [DefiController::class, 'refuser'])->whereNumber('id');

        // Questions associées
        Route::post('/{defiId}/questions', [QuestionDefiController::class, 'store'])->whereNumber('defiId');

        // Indices associés
        Route::post('/{defiId}/indices', [IndiceController::class, 'store'])->whereNumber('defiId');
    });

    // Questions (modification/suppression et options)
    Route::prefix('questions-defi')->group(function (): void {
        Route::put('/{id}', [QuestionDefiController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [QuestionDefiController::class, 'destroy'])->whereNumber('id');
        Route::post('/{id}/options', [QuestionDefiController::class, 'addOption'])->whereNumber('id');
    });

    // Options de réponse
    Route::prefix('options-reponse')->group(function (): void {
        Route::put('/{id}', [QuestionDefiController::class, 'updateOption'])->whereNumber('id');
        Route::delete('/{id}', [QuestionDefiController::class, 'destroyOption'])->whereNumber('id');
    });

    // Indices (modification/suppression)
    Route::prefix('indices')->group(function (): void {
        Route::put('/{id}', [IndiceController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [IndiceController::class, 'destroy'])->whereNumber('id');
    });

    // Phase 7: Notifications et décisions administratives
    Route::prefix('notifications')->group(function (): void {
        Route::get('/', [NotificationAdminController::class, 'index']);
        Route::get('/{id}', [NotificationAdminController::class, 'show'])->whereNumber('id');
        Route::patch('/{id}/read', [NotificationAdminController::class, 'markAsRead'])->whereNumber('id');
    });

    Route::post('/decisions', [NotificationAdminController::class, 'storeDecision']);
    Route::post('/students/{id}/challenges/{challengeId}/decision', [NotificationAdminController::class, 'storeDecision']);

    // Phase 8: Administration du suivi IA des difficultés et maîtrise & Phase 7 Analyse
    Route::prefix('ai')->group(function (): void {
        Route::get('/students/{id}/difficulties', [AdminAIDifficultyController::class, 'getStudentDifficulties'])->whereNumber('id');
        Route::get('/students/{id}/mastery', [AdminAIDifficultyController::class, 'getStudentMastery'])->whereNumber('id');

        // Phase 7: Analyse pédagogique des étudiants par IA
        Route::get('/stats', [AIAnalysisController::class, 'stats']);
        Route::get('/students', [AIAnalysisController::class, 'students']);
        Route::get('/students/{id}/preview', [AIAnalysisController::class, 'previewData'])->whereNumber('id');
        Route::post('/students/{id}/analyze', [AIAnalysisController::class, 'analyze'])->whereNumber('id');
        Route::get('/students/{id}/history', [AIAnalysisController::class, 'studentHistory'])->whereNumber('id');
        Route::get('/analyses/{id}', [AIAnalysisController::class, 'showAnalysis'])->whereNumber('id');

        // Agent IA administrateur (orchestration Cloudflare, lecture seule à ce stade)
        Route::post('/agent/run', [AgentController::class, 'run'])->name('admin.ai.agent.run');
    });

    // Phase 9: Module de test de positionnement initial
    Route::prefix('positioning-tests')->group(function (): void {
        Route::get('/', [AdminPositionnementController::class, 'index']);
        Route::post('/', [AdminPositionnementController::class, 'store']);
        Route::get('/{id}', [AdminPositionnementController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [AdminPositionnementController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [AdminPositionnementController::class, 'destroy'])->whereNumber('id');

        Route::post('/{id}/questions', [AdminPositionnementController::class, 'storeQuestion'])->whereNumber('id');
        Route::put('/{id}/questions/{questionId}', [AdminPositionnementController::class, 'updateQuestion'])
            ->whereNumber('id')
            ->whereNumber('questionId');
        Route::delete('/{id}/questions/{questionId}', [AdminPositionnementController::class, 'destroyQuestion'])
            ->whereNumber('id')
            ->whereNumber('questionId');

        Route::get('/{id}/results', [AdminPositionnementController::class, 'results'])->whereNumber('id');
        Route::get('/{id}/results/{studentId}', [AdminPositionnementController::class, 'studentResult'])
            ->whereNumber('id')
            ->whereNumber('studentId');
    });

    // Phase 10: Tableaux de bord et statistiques administrateur
    Route::get('/dashboard', [AdminDashboardController::class, 'dashboard']);
    Route::prefix('statistics')->group(function (): void {
        Route::get('/global', [AdminDashboardController::class, 'global']);
        Route::get('/groups', [AdminDashboardController::class, 'groups']);
        Route::get('/groups/{groupId}', [AdminDashboardController::class, 'groupStats'])->whereNumber('groupId');
        Route::get('/students', [AdminDashboardController::class, 'students']);
        Route::get('/students/{studentId}', [AdminDashboardController::class, 'studentStats'])->whereNumber('studentId');
        Route::get('/challenges', [AdminDashboardController::class, 'challenges']);
    });
    Route::get('/activity-history', [ActivityHistoryController::class, 'adminIndex']);
    Route::get('/activity-history/{id}', [ActivityHistoryController::class, 'adminShow'])->whereNumber('id');

    // Phase 6: consultation en lecture seule, limitée aux cours créés par l'admin.
    Route::get('/tentatives', [AdminTentativeController::class, 'index']);
    Route::get('/tentatives/{idTentative}', [AdminTentativeController::class, 'show'])->whereNumber('idTentative');

    // Phase 7B : consultation XP et badges d'un étudiant.
    Route::prefix('students/{id}/gamification')->group(function (): void {
        Route::get('/xp', [GamificationController::class, 'adminXp'])->whereNumber('id');
        Route::get('/xp/history', [GamificationController::class, 'adminHistorique'])->whereNumber('id');
        Route::get('/badges', [GamificationController::class, 'adminBadges'])->whereNumber('id');
        Route::get('/statistics', [GamificationController::class, 'adminStatistiques'])->whereNumber('id');
    });

    // Phase 11 : Examens finaux et correction assistée par IA
    Route::prefix('exams')->group(function (): void {
        Route::get('/', [AdminExamController::class, 'index']);
        Route::post('/', [AdminExamController::class, 'store']);
        Route::get('/{id}', [AdminExamController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [AdminExamController::class, 'update'])->whereNumber('id');
        Route::post('/{id}/publish', [AdminExamController::class, 'publish'])->whereNumber('id');
        Route::get('/{id}/submissions', [AdminExamController::class, 'submissions'])->whereNumber('id');

        Route::post('/{id}/questions', [AdminExamQuestionController::class, 'store'])->whereNumber('id');
        Route::put('/{id}/questions/{questionId}', [AdminExamQuestionController::class, 'update'])->whereNumber('id')->whereNumber('questionId');
        Route::delete('/{id}/questions/{questionId}', [AdminExamQuestionController::class, 'destroy'])->whereNumber('id')->whereNumber('questionId');
    });

    Route::prefix('exam-submissions')->group(function (): void {
        Route::get('/{id}', [AdminExamCorrectionController::class, 'showSubmission'])->whereNumber('id');
        Route::post('/{id}/ai-correction', [AdminExamCorrectionController::class, 'requestAICorrection'])->whereNumber('id');
        Route::put('/{id}/correction', [AdminExamCorrectionController::class, 'updateCorrection'])->whereNumber('id');
        Route::post('/{id}/validate', [AdminExamCorrectionController::class, 'validateCorrection'])->whereNumber('id');
        Route::post('/{id}/publish-result', [AdminExamCorrectionController::class, 'publishResult'])->whereNumber('id');
    });
});

// =========================================================================
// 3. Espace Étudiant (Rôle ETUDIANT)
// =========================================================================
Route::middleware(['auth:sanctum', 'active', 'role:ETUDIANT'])->prefix('etudiant')->group(function (): void {
    Route::prefix('simulations')->group(function (): void {
        Route::get('/', [SimulationController::class, 'indexForStudent']);
        Route::get('/{id}', [SimulationController::class, 'showForStudent'])->whereNumber('id');
        Route::post('/{id}/attempts', [SimulationController::class, 'start'])->whereNumber('id');
        Route::post('/attempts/{attempt}/complete', [SimulationController::class, 'complete'])->whereNumber('attempt');
    });
    // Phase 2: Groupe & Profil
    Route::get('/mon-groupe', [EtudiantEspaceController::class, 'monGroupe']);
    Route::get('/profil', [EtudiantEspaceController::class, 'profil']);

    // Phase 3: Consultation Pédagogique (Cours autorisés uniquement)
    Route::get('/cours', [EtudiantCoursController::class, 'index']);
    Route::get('/cours/{id}', [EtudiantCoursController::class, 'show'])->whereNumber('id');
    Route::get('/chapitres/{id}', [EtudiantCoursController::class, 'showChapitre'])->whereNumber('id');
    Route::get('/lecons/{id}', [EtudiantCoursController::class, 'showLecon'])->whereNumber('id');
    Route::get('/ressources/{id}/fichier', [EtudiantCoursController::class, 'downloadRessource'])->whereNumber('id');

    // Phase 4: Parcours de Jeu & Choix Personnage IA
    Route::get('/mon-parcours', [EtudiantJeuController::class, 'monParcours']);
    Route::get('/personnages-ia', [EtudiantJeuController::class, 'personnages']);
    Route::post('/choix-personnage', [EtudiantJeuController::class, 'choisirPersonnage']);
    Route::get('/choix-personnage', [EtudiantJeuController::class, 'monPersonnage']);

    // Phase 5: Consultation des Défis Validés
    Route::get('/defis', [EtudiantDefiController::class, 'index']);
    Route::get('/defis/{id}', [EtudiantDefiController::class, 'show'])->whereNumber('id');

    // Phase 6: Gestion des Tentatives et Réponses
    Route::post('/defis/{idDefi}/start', [TentativeController::class, 'start'])->whereNumber('idDefi');
    Route::post('/tentatives/{idTentative}/reponses', [TentativeController::class, 'storeReponse'])->whereNumber('idTentative');
    Route::post('/tentatives/{idTentative}/submit', [TentativeController::class, 'submit'])->whereNumber('idTentative');
    Route::get('/tentatives', [TentativeController::class, 'index']);
    Route::get('/tentatives/{idTentative}', [TentativeController::class, 'show'])->whereNumber('idTentative');

    // Phase 7: Indices, Étoiles et Progression
    Route::get('/defis/{idDefi}/hints', [HintController::class, 'index'])->whereNumber('idDefi');
    Route::post('/defis/{idDefi}/hints/{hintId}/use', [HintController::class, 'useHint'])->whereNumber('idDefi')->whereNumber('hintId');
    Route::get('/stars', [StarController::class, 'getStars']);
    Route::get('/stars/history', [StarController::class, 'getHistory']);
    Route::get('/progress', [ProgressionController::class, 'getProgress']);
    Route::get('/progress/rooms', [ProgressionController::class, 'getRooms']);
    Route::get('/progress/rooms/{id}', [ProgressionController::class, 'getRoom'])->whereNumber('id');

    // Phase 7B : données de gamification personnelles en lecture seule.
    Route::prefix('gamification')->group(function (): void {
        Route::get('/xp', [GamificationController::class, 'studentXp']);
        Route::get('/xp/history', [GamificationController::class, 'studentHistorique']);
        Route::get('/badges', [GamificationController::class, 'studentCatalogue']);
        Route::get('/badges/obtained', [GamificationController::class, 'studentBadgesObtenus']);
        Route::get('/statistics', [GamificationController::class, 'studentStatistiques']);
    });

    // Phase 8: Assistance IA (Chatbot de cours & Compagnon de jeu)
    Route::prefix('ai')->group(function (): void {
        // Chatbot de cours
        Route::post('/course-chat', [ChatbotController::class, 'start']);
        Route::get('/course-conversations', [ChatbotController::class, 'index']);
        Route::get('/course-conversations/{id}', [ChatbotController::class, 'show'])->whereNumber('id');
        Route::post('/course-conversations/{id}/messages', [ChatbotController::class, 'sendMessage'])->whereNumber('id');
        Route::post('/course-conversations/{id}/close', [ChatbotController::class, 'close'])->whereNumber('id');

        // Compagnon IA de jeu
        Route::post('/companion-chat', [CompanionController::class, 'start']);
        Route::get('/companion-conversations', [CompanionController::class, 'index']);
        Route::get('/companion-conversations/{id}', [CompanionController::class, 'show'])->whereNumber('id');
        Route::post('/companion-conversations/{id}/messages', [CompanionController::class, 'sendMessage'])->whereNumber('id');

        // Difficultés et Maîtrise
        Route::get('/difficulties', [DifficultyMasteryController::class, 'getDifficulties']);
        Route::get('/mastery', [DifficultyMasteryController::class, 'getMastery']);
        Route::get('/mastery/{notionId}', [DifficultyMasteryController::class, 'getMasteryForNotion'])->whereNumber('notionId');
    });

    // Phase 9: Test de positionnement initial
    Route::get('/positioning-test', [StudentPositionnementController::class, 'currentGroupTest']);
    Route::get('/positioning-test/{id}', [StudentPositionnementController::class, 'show'])->whereNumber('id');
    Route::post('/positioning-test/{id}/submit', [StudentPositionnementController::class, 'submit'])->whereNumber('id');
    Route::get('/positioning-results', [StudentPositionnementController::class, 'myResults']);
    Route::get('/positioning-results/{id}', [StudentPositionnementController::class, 'showResult'])->whereNumber('id');

    // Phase 10 : Tableau de bord et historique personnel
    Route::get('/dashboard', [StudentDashboardController::class, 'dashboard']);
    Route::get('/statistics', [StudentDashboardController::class, 'statistics']);
    Route::get('/progression', [StudentDashboardController::class, 'progression']);
    Route::get('/score-evolution', [StudentDashboardController::class, 'scoreEvolution']);
    Route::get('/activity-history', [ActivityHistoryController::class, 'studentIndex']);

    // Phase 11 : Examens finaux
    Route::prefix('exams')->group(function (): void {
        Route::get('/', [StudentExamController::class, 'index']);
        Route::get('/{id}', [StudentExamController::class, 'show'])->whereNumber('id');
        Route::post('/{id}/start', [StudentExamController::class, 'start'])->whereNumber('id');
        Route::post('/{id}/submit', [StudentExamController::class, 'submit'])->whereNumber('id');
    });
    Route::get('/exam-submissions', [StudentExamController::class, 'mySubmissions']);
    Route::get('/exam-submissions/{id}/result', [StudentExamController::class, 'myResult'])->whereNumber('id');
});

// Alias /student pour compatibilité avec l'énoncé du prompt
Route::middleware(['auth:sanctum', 'active', 'role:ETUDIANT'])->prefix('student')->group(function (): void {
    Route::get('/defis', [EtudiantDefiController::class, 'index']);
    Route::get('/defis/{id}', [EtudiantDefiController::class, 'show'])->whereNumber('id');
    Route::post('/defis/{idDefi}/start', [TentativeController::class, 'start'])->whereNumber('idDefi');
    Route::post('/tentatives/{idTentative}/reponses', [TentativeController::class, 'storeReponse'])->whereNumber('idTentative');
    Route::post('/tentatives/{idTentative}/submit', [TentativeController::class, 'submit'])->whereNumber('idTentative');
    Route::get('/tentatives', [TentativeController::class, 'index']);
    Route::get('/tentatives/{idTentative}', [TentativeController::class, 'show'])->whereNumber('idTentative');

    // Phase 7: Routes /student/...
    Route::get('/challenges/{id}/hints', [HintController::class, 'index'])->whereNumber('id');
    Route::post('/challenges/{id}/hints/{hintId}/use', [HintController::class, 'useHint'])->whereNumber('id')->whereNumber('hintId');
    Route::get('/defis/{id}/hints', [HintController::class, 'index'])->whereNumber('id');
    Route::post('/defis/{id}/hints/{hintId}/use', [HintController::class, 'useHint'])->whereNumber('id')->whereNumber('hintId');
    Route::get('/stars', [StarController::class, 'getStars']);
    Route::get('/stars/history', [StarController::class, 'getHistory']);
    Route::get('/progress', [ProgressionController::class, 'getProgress']);
    Route::get('/progress/rooms', [ProgressionController::class, 'getRooms']);
    Route::get('/progress/rooms/{id}', [ProgressionController::class, 'getRoom'])->whereNumber('id');

    // Phase 7B : alias étudiant des endpoints de gamification.
    Route::prefix('gamification')->group(function (): void {
        Route::get('/xp', [GamificationController::class, 'studentXp']);
        Route::get('/xp/history', [GamificationController::class, 'studentHistorique']);
        Route::get('/badges', [GamificationController::class, 'studentCatalogue']);
        Route::get('/badges/obtained', [GamificationController::class, 'studentBadgesObtenus']);
        Route::get('/statistics', [GamificationController::class, 'studentStatistiques']);
    });

    // Phase 8: Routes /student/ai/...
    Route::prefix('ai')->group(function (): void {
        Route::post('/course-chat', [ChatbotController::class, 'start']);
        Route::get('/course-conversations', [ChatbotController::class, 'index']);
        Route::get('/course-conversations/{id}', [ChatbotController::class, 'show'])->whereNumber('id');
        Route::post('/course-conversations/{id}/messages', [ChatbotController::class, 'sendMessage'])->whereNumber('id');
        Route::post('/course-conversations/{id}/close', [ChatbotController::class, 'close'])->whereNumber('id');

        Route::post('/companion-chat', [CompanionController::class, 'start']);
        Route::get('/companion-conversations', [CompanionController::class, 'index']);
        Route::get('/companion-conversations/{id}', [CompanionController::class, 'show'])->whereNumber('id');
        Route::post('/companion-conversations/{id}/messages', [CompanionController::class, 'sendMessage'])->whereNumber('id');

        Route::get('/difficulties', [DifficultyMasteryController::class, 'getDifficulties']);
        Route::get('/mastery', [DifficultyMasteryController::class, 'getMastery']);
        Route::get('/mastery/{notionId}', [DifficultyMasteryController::class, 'getMasteryForNotion'])->whereNumber('notionId');
    });

    // Phase 9: Test de positionnement initial
    Route::get('/positioning-test', [StudentPositionnementController::class, 'currentGroupTest']);
    Route::get('/positioning-test/{id}', [StudentPositionnementController::class, 'show'])->whereNumber('id');
    Route::post('/positioning-test/{id}/submit', [StudentPositionnementController::class, 'submit'])->whereNumber('id');
    Route::get('/positioning-results', [StudentPositionnementController::class, 'myResults']);
    Route::get('/positioning-results/{id}', [StudentPositionnementController::class, 'showResult'])->whereNumber('id');

    // Phase 10 : Tableau de bord et historique personnel
    Route::get('/dashboard', [StudentDashboardController::class, 'dashboard']);
    Route::get('/statistics', [StudentDashboardController::class, 'statistics']);
    Route::get('/progression', [StudentDashboardController::class, 'progression']);
    Route::get('/score-evolution', [StudentDashboardController::class, 'scoreEvolution']);
    Route::get('/activity-history', [ActivityHistoryController::class, 'studentIndex']);

    // Phase 11 : Examens finaux
    Route::prefix('exams')->group(function (): void {
        Route::get('/', [StudentExamController::class, 'index']);
        Route::get('/{id}', [StudentExamController::class, 'show'])->whereNumber('id');
        Route::post('/{id}/start', [StudentExamController::class, 'start'])->whereNumber('id');
        Route::post('/{id}/submit', [StudentExamController::class, 'submit'])->whereNumber('id');
    });
    Route::get('/exam-submissions', [StudentExamController::class, 'mySubmissions']);
    Route::get('/exam-submissions/{id}/result', [StudentExamController::class, 'myResult'])->whereNumber('id');
});
