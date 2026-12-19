<?php

use App\Http\Controllers\Api\Admin\AccessCodeController;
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
use App\Http\Controllers\Api\Admin\CleAdminController;
use App\Http\Controllers\Api\Admin\CoursController;
use App\Http\Controllers\Api\Admin\CourseChapterGenerationController;
use App\Http\Controllers\Api\Admin\DefiController;
use App\Http\Controllers\Api\Admin\EtapeParcoursController;
use App\Http\Controllers\Api\Admin\EtudiantController;
use App\Http\Controllers\Api\Admin\EvaluationChapitreController;
use App\Http\Controllers\Api\Admin\GroupeController;
use App\Http\Controllers\Api\Admin\IndiceController;
use App\Http\Controllers\Api\Admin\LeconController;
use App\Http\Controllers\Api\Admin\NotificationAdminController;
use App\Http\Controllers\Api\Admin\ObjectifPedagogiqueController;
use App\Http\Controllers\Api\Admin\ParcoursController;
use App\Http\Controllers\Api\Admin\PedagogicalAIController;
use App\Http\Controllers\Api\Admin\PersonnageIAController;
use App\Http\Controllers\Api\Admin\QuestionDefiController;
use App\Http\Controllers\Api\Admin\RessourceController;
use App\Http\Controllers\Api\Admin\SalleJeuController;
use App\Http\Controllers\Api\Admin\SupabaseStorageController;
use App\Http\Controllers\Api\ActivityHistoryController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\GamificationController;
use App\Http\Controllers\Api\Etudiant\ChatbotController;
use App\Http\Controllers\Api\Etudiant\CleController;
use App\Http\Controllers\Api\Etudiant\CompanionController;
use App\Http\Controllers\Api\Etudiant\EquipeController;
use App\Http\Controllers\Api\Etudiant\DifficultyMasteryController;
use App\Http\Controllers\Api\Etudiant\CommentaireController;
use App\Http\Controllers\Api\Etudiant\EtudiantCoursController;
use App\Http\Controllers\Api\Etudiant\EtudiantDefiController;
use App\Http\Controllers\Api\Etudiant\EtudiantEspaceController;
use App\Http\Controllers\Api\Etudiant\ParcoursChapitreController;
use App\Http\Controllers\Api\Etudiant\RagStudentHelpController;
use App\Http\Controllers\Api\Etudiant\EtudiantJeuController;
use App\Http\Controllers\Api\Etudiant\HintController;
use App\Http\Controllers\Api\Etudiant\ProgressionController;
use App\Http\Controllers\Api\Etudiant\RecommandationController;
use App\Http\Controllers\Api\Etudiant\StarController;
use App\Http\Controllers\Api\Etudiant\StudentDashboardController;
use App\Http\Controllers\Api\Etudiant\StudentExamController;
use App\Http\Controllers\Api\Etudiant\StudentPositionnementController;
use App\Http\Controllers\Api\Etudiant\TentativeController;
use App\Http\Controllers\Api\UserFeedbackController;
use App\Http\Controllers\Api\NotificationController;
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
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::get('/google/redirect', [GoogleAuthController::class, 'redirect']);
    Route::get('/google/callback', [GoogleAuthController::class, 'callback']);

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [UtilisateurController::class, 'me']);
    });
});

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::get('/utilisateur/me', [UtilisateurController::class, 'me']);

    Route::prefix('notifications')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index']);
        Route::patch('/{id}/read', [NotificationController::class, 'markAsRead'])->whereNumber('id');
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
    });
});

// =========================================================================
// 2. Espace Administrateur (Rôle ADMIN)
// =========================================================================
Route::middleware(['auth:sanctum', 'active', 'role:ADMIN'])->prefix('admin')->group(function (): void {
    Route::prefix('simulations')->group(function (): void {
        Route::get('/', [SimulationController::class, 'index']);
        Route::get('/templates', [SimulationController::class, 'templates']);
        Route::get('/chapitres', [SimulationController::class, 'chapitres']);
        Route::post('/generate', [SimulationController::class, 'generate'])->middleware('throttle:ai-admin');
        Route::post('/suggest', [SimulationController::class, 'suggest'])->middleware('throttle:10,1');
        Route::post('/', [SimulationController::class, 'store']);
        Route::put('/{simulation}', [SimulationController::class, 'update'])->whereNumber('simulation');
        Route::get('/{simulation}', [SimulationController::class, 'show'])->whereNumber('simulation');
        Route::post('/{simulation}/approve', [SimulationController::class, 'approve'])->whereNumber('simulation');
        Route::post('/{simulation}/publish', [SimulationController::class, 'publish'])->whereNumber('simulation');
    });
    // --- Phase 2: Gestion des étudiants & validation des inscriptions ---
    Route::get('/inscriptions', [EtudiantController::class, 'inscriptions']);
    Route::prefix('etudiants')->group(function (): void {
        Route::post('/', [EtudiantController::class, 'store']);
        Route::get('/', [EtudiantController::class, 'index']);
        Route::get('/{id}', [EtudiantController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [EtudiantController::class, 'update'])->whereNumber('id');
        Route::patch('/{id}/statut', [EtudiantController::class, 'updateStatut'])->whereNumber('id');
        Route::post('/{id}/valider', [EtudiantController::class, 'valider'])->whereNumber('id');
        Route::post('/{id}/refuser', [EtudiantController::class, 'refuser'])->whereNumber('id');
        Route::post('/{id}/suspendre', [EtudiantController::class, 'suspendre'])->whereNumber('id');
        Route::post('/{id}/reactiver', [EtudiantController::class, 'reactiver'])->whereNumber('id');
        Route::get('/{id}/decisions', [EtudiantController::class, 'decisions'])->whereNumber('id');
        Route::post('/{id}/changer-groupe', [EtudiantController::class, 'changerGroupe'])->whereNumber('id');
    });

    // --- Phase 2: Gestion des groupes ---
    Route::prefix('groupes')->group(function (): void {
        Route::post('/', [GroupeController::class, 'store']);
        Route::get('/', [GroupeController::class, 'index']);
        Route::get('/{id}', [GroupeController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [GroupeController::class, 'update'])->whereNumber('id');
        Route::patch('/{id}/archiver', [GroupeController::class, 'archiver'])->whereNumber('id');

        Route::get('/{id}/cours', [GroupeController::class, 'coursAssocies'])->whereNumber('id');
        Route::post('/{id}/cours', [GroupeController::class, 'associerCours'])->whereNumber('id');
        Route::delete('/{idGroupe}/cours/{idCours}', [GroupeController::class, 'retirerCours'])
            ->whereNumber('idGroupe')
            ->whereNumber('idCours');

        Route::get('/{id}/etudiants', [GroupeController::class, 'etudiants'])->whereNumber('id');
        Route::get('/{id}/progressions', [GroupeController::class, 'progressions'])->whereNumber('id');
        Route::get('/{id}/statistiques', [GroupeController::class, 'statistiques'])->whereNumber('id');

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

        // Brouillons de chapitres générés par Cloudflare depuis un PDF (tranches de 10 pages)
        Route::post('/{idCours}/generate-chapters-from-pdf', [CourseChapterGenerationController::class, 'generate'])->whereNumber('idCours');
    });

    // --- Phase 4B: Codes d'accès sécurisés aux cours ---
    Route::prefix('codes-acces')->group(function (): void {
        Route::get('/', [AccessCodeController::class, 'index']);
        Route::post('/', [AccessCodeController::class, 'store']);
        Route::put('/{id}', [AccessCodeController::class, 'update'])->whereNumber('id');
        Route::post('/{id}/renouveler', [AccessCodeController::class, 'renew'])->whereNumber('id');
        Route::patch('/{id}/desactiver', [AccessCodeController::class, 'deactivate'])->whereNumber('id');
        Route::get('/{id}/utilisations', [AccessCodeController::class, 'usages'])->whereNumber('id');
    });

    // --- Phase 3: Gestion des chapitres ---
    Route::prefix('chapitres')->group(function (): void {
        Route::get('/{id}', [ChapitreController::class, 'show'])->whereNumber('id');
        Route::put('/{id}', [ChapitreController::class, 'update'])->whereNumber('id');
        Route::patch('/{id}/publication', [ChapitreController::class, 'updatePublication'])->whereNumber('id');
        Route::delete('/{id}', [ChapitreController::class, 'destroy'])->whereNumber('id');

        // Leçons et objectifs imbriqués dans un chapitre
        Route::post('/{idChapitre}/lecons', [LeconController::class, 'store'])->whereNumber('idChapitre');
        Route::get('/{idChapitre}/lecons', [LeconController::class, 'index'])->whereNumber('idChapitre');
        Route::post('/{idChapitre}/generate-lesson', [ChapitreController::class, 'generateLesson'])->whereNumber('idChapitre');
        Route::post('/{idChapitre}/generate-lessons-from-pdf', [ChapitreController::class, 'generateLessonsFromPdf'])->whereNumber('idChapitre');
        Route::post('/{idChapitre}/objectifs', [ObjectifPedagogiqueController::class, 'store'])->whereNumber('idChapitre');
        Route::get('/{idChapitre}/objectifs', [ObjectifPedagogiqueController::class, 'index'])->whereNumber('idChapitre');
        Route::post('/{idChapitre}/ressources', [\App\Http\Controllers\Api\Admin\RessourceController::class, 'storeForChapter'])->whereNumber('idChapitre');
        Route::get('/{idChapitre}/ressources', [\App\Http\Controllers\Api\Admin\RessourceController::class, 'indexForChapter'])->whereNumber('idChapitre');
        Route::get('/{idChapitre}/evaluation', [EvaluationChapitreController::class, 'show'])->whereNumber('idChapitre');
        Route::put('/{idChapitre}/evaluation', [EvaluationChapitreController::class, 'upsert'])->whereNumber('idChapitre');
    });

    // --- Phase 3: Gestion des leçons ---
    Route::prefix('lecons')->group(function (): void {
        Route::get('/{id}', [LeconController::class, 'show'])->whereNumber('id');
        Route::get('/{id}/preview', [LeconController::class, 'preview'])->whereNumber('id');
        Route::put('/{id}', [LeconController::class, 'update'])->whereNumber('id');
        Route::patch('/{id}/publication', [LeconController::class, 'updatePublication'])->whereNumber('id');
        Route::delete('/{id}', [LeconController::class, 'destroy'])->whereNumber('id');
        Route::post('/{id}/generate-content', [LeconController::class, 'generateContent'])->whereNumber('id');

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
        Route::post('/{id}/generate-defis', [SalleJeuController::class, 'generateDefis'])
            ->whereNumber('id')
            ->middleware('throttle:ai-admin');
        Route::get('/', [SalleJeuController::class, 'index']);
        Route::post('/', [SalleJeuController::class, 'store'])->middleware('throttle:upload');
        Route::get('/{id}/progressions', [SalleJeuController::class, 'progressions'])->whereNumber('id');
        Route::put('/{id}/defis/ordre', [DefiController::class, 'reordonner'])->whereNumber('id');
        Route::get('/{id}', [SalleJeuController::class, 'show'])->whereNumber('id');
        Route::post('/{id}', [SalleJeuController::class, 'update'])->whereNumber('id')->middleware('throttle:upload');
        Route::put('/{id}', [SalleJeuController::class, 'update'])->whereNumber('id')->middleware('throttle:upload');
        Route::delete('/{id}', [SalleJeuController::class, 'destroy'])->whereNumber('id');
    });

    // --- Extension Escape Game : clés et récompenses ---
    Route::prefix('cles')->group(function (): void {
        Route::get('/', [CleAdminController::class, 'index']);
        Route::post('/', [CleAdminController::class, 'store']);
        Route::put('/{id}', [CleAdminController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [CleAdminController::class, 'destroy'])->whereNumber('id');
        Route::post('/{id}/attribuer', [CleAdminController::class, 'attribuer'])->whereNumber('id');
    });

    // --- Extension Escape Game : règles de récompenses (badges / étoiles) ---
    Route::prefix('recompenses')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Api\Admin\RecompenseAdminController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\Api\Admin\RecompenseAdminController::class, 'store']);
        Route::put('/{id}', [\App\Http\Controllers\Api\Admin\RecompenseAdminController::class, 'update'])->whereNumber('id');
        Route::delete('/{id}', [\App\Http\Controllers\Api\Admin\RecompenseAdminController::class, 'destroy'])->whereNumber('id');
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
        Route::post('/generer', [DefiController::class, 'generate'])->name('admin.defis.generate')->middleware('throttle:ai-admin');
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
        Route::post('/students/{id}/analyze', [AIAnalysisController::class, 'analyze'])->whereNumber('id')->middleware('throttle:ai-admin');
        Route::get('/students/{id}/history', [AIAnalysisController::class, 'studentHistory'])->whereNumber('id');
        Route::get('/analyses/{id}', [AIAnalysisController::class, 'showAnalysis'])->whereNumber('id');

        // Agent IA administrateur (orchestration Cloudflare, lecture seule à ce stade)
        Route::post('/agent/run', [AgentController::class, 'run'])->name('admin.ai.agent.run')->middleware('throttle:ai-admin');

        // Cloudflare Workers AI + RAG : génération pédagogique structurée (brouillons à valider)
        Route::get('/capabilities', [PedagogicalAIController::class, 'capabilities']);
        Route::post('/generate-activity', [PedagogicalAIController::class, 'generateActivity'])->middleware('throttle:ai-admin');
        Route::post('/defis/{idDefi}/regenerate', [PedagogicalAIController::class, 'regenerateDefi'])->whereNumber('idDefi')->middleware('throttle:ai-admin');
        Route::get('/generation-history', [PedagogicalAIController::class, 'history']);
    });

    // Supabase Storage — bucket des PDF de cours (copies serveur via clé secrète)
    Route::prefix('supabase')->group(function (): void {
        Route::get('/storage', [SupabaseStorageController::class, 'index']);
        Route::post('/storage/copy', [SupabaseStorageController::class, 'copy']);
    });
    Route::get('/feedback', [UserFeedbackController::class, 'index']);

    // Phase 9: Module de test de positionnement initial
    Route::prefix('positioning-tests')->group(function (): void {
        Route::get('/', [AdminPositionnementController::class, 'index']);
        Route::post('/', [AdminPositionnementController::class, 'store']);
        Route::post('/generate-questions', [AdminPositionnementController::class, 'generateQuestions']);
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
        Route::put('/{id}/results/{studentId}/validation', [AdminPositionnementController::class, 'validateDiagnostic'])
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
        Route::get('/chapters', [AdminDashboardController::class, 'chapters']);
        Route::get('/rooms', [AdminDashboardController::class, 'rooms']);
        Route::get('/blocked-students', [AdminDashboardController::class, 'blockedStudents']);
        Route::get('/export', [AdminDashboardController::class, 'export']);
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
    Route::get('/mes-groupes', [EtudiantEspaceController::class, 'mesGroupes']);
    Route::get('/profil', [EtudiantEspaceController::class, 'profil']);

    // Barre de commentaires des utilisateurs (fin de page étudiant)
    Route::get('/commentaires', [CommentaireController::class, 'index']);
    Route::post('/commentaires', [CommentaireController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/feedback', [UserFeedbackController::class, 'store'])->middleware('throttle:feedback');

    // Phase 3 & 4B: Catalogue global & Consultation Pédagogique
    Route::get('/cours/catalogue', [EtudiantCoursController::class, 'catalogue']);
    Route::get('/cours', [EtudiantCoursController::class, 'index']);
    Route::get('/cours/{id}/presentation', [EtudiantCoursController::class, 'presentation'])->whereNumber('id');
    Route::post('/cours/{id}/code-acces', [EtudiantCoursController::class, 'validerCodeAcces'])
        ->whereNumber('id')
        ->middleware('throttle:10,1');
    Route::get('/cours/{id}', [EtudiantCoursController::class, 'show'])->whereNumber('id');
    Route::get('/cours/{idCours}/parcours', [ParcoursChapitreController::class, 'parcoursCours'])->whereNumber('idCours');
    Route::get('/chapitres/{id}', [EtudiantCoursController::class, 'showChapitre'])->whereNumber('id');
    Route::post('/chapitres/{idChapitre}/terminer', [ParcoursChapitreController::class, 'terminerChapitre'])->whereNumber('idChapitre');
    Route::get('/chapitres/{idChapitre}/evaluation', [ParcoursChapitreController::class, 'showEvaluation'])->whereNumber('idChapitre');
    Route::post('/chapitres/{idChapitre}/evaluation/soumettre', [ParcoursChapitreController::class, 'soumettreEvaluation'])->whereNumber('idChapitre');
    Route::get('/chapitres/{idChapitre}/escape-game', [ParcoursChapitreController::class, 'escapeGame'])->whereNumber('idChapitre');
    Route::get('/lecons/{id}', [EtudiantCoursController::class, 'showLecon'])->whereNumber('id');
    Route::post('/lecons/{id}/progression', [EtudiantCoursController::class, 'updateProgressionLecon'])->whereNumber('id');
    Route::post('/lecons/{id}/verifier-activite', [EtudiantCoursController::class, 'verifierActiviteLecon'])->whereNumber('id');
    Route::get('/ressources/{id}/fichier', [EtudiantCoursController::class, 'downloadRessource'])->whereNumber('id');
    Route::get('/ressources/{id}/progression-pdf', [EtudiantCoursController::class, 'getProgressionPdf'])->whereNumber('id');
    Route::put('/ressources/{id}/progression-pdf', [EtudiantCoursController::class, 'updateProgressionPdf'])->whereNumber('id');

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

    // Extension Escape Game : clés de jeu et équipes collaboratives
    Route::prefix('cles')->group(function (): void {
        Route::get('/', [CleController::class, 'index']);
        Route::post('/consommer', [CleController::class, 'consommer'])->middleware('throttle:10,1');
    });
    Route::prefix('equipes')->group(function (): void {
        Route::get('/', [EquipeController::class, 'index']);
        Route::post('/', [EquipeController::class, 'store']);
        Route::post('/rejoindre', [EquipeController::class, 'rejoindre']);
        Route::get('/{id}', [EquipeController::class, 'show'])->whereNumber('id');
        Route::delete('/{id}/quitter', [EquipeController::class, 'quitter'])->whereNumber('id');
    });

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
        Route::post('/course-chat', [ChatbotController::class, 'start'])->middleware('throttle:ai-chat');
        Route::get('/course-conversations', [ChatbotController::class, 'index']);
        Route::get('/course-conversations/{id}', [ChatbotController::class, 'show'])->whereNumber('id');
        Route::post('/course-conversations/{id}/messages', [ChatbotController::class, 'sendMessage'])->whereNumber('id')->middleware('throttle:ai-chat');
        Route::post('/course-conversations/{id}/close', [ChatbotController::class, 'close'])->whereNumber('id');

        // Compagnon IA de jeu
        Route::post('/companion-chat', [CompanionController::class, 'start'])->middleware('throttle:ai-chat');
        Route::get('/companion-conversations', [CompanionController::class, 'index']);
        Route::get('/companion-conversations/{id}', [CompanionController::class, 'show'])->whereNumber('id');
        Route::post('/companion-conversations/{id}/messages', [CompanionController::class, 'sendMessage'])->whereNumber('id')->middleware('throttle:ai-chat');
        Route::post('/companion-conversations/{id}/close', [CompanionController::class, 'close'])->whereNumber('id');

        // Difficultés et Maîtrise & aide contextuelle RAG
        Route::post('/lesson-help', [RagStudentHelpController::class, 'lessonHelp'])->middleware('throttle:ai-chat');
        Route::post('/challenge-help', [RagStudentHelpController::class, 'challengeHelp'])->middleware('throttle:ai-chat');
        Route::get('/difficulties', [DifficultyMasteryController::class, 'getDifficulties']);
        Route::get('/mastery', [DifficultyMasteryController::class, 'getMastery']);
        Route::get('/mastery/{notionId}', [DifficultyMasteryController::class, 'getMasteryForNotion'])->whereNumber('notionId');
        Route::get('/recommandations', [RecommandationController::class, 'index']);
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
    Route::get('/cours/{idCours}/parcours', [ParcoursChapitreController::class, 'parcoursCours'])->whereNumber('idCours');
    Route::post('/chapitres/{idChapitre}/terminer', [ParcoursChapitreController::class, 'terminerChapitre'])->whereNumber('idChapitre');
    Route::get('/chapitres/{idChapitre}/evaluation', [ParcoursChapitreController::class, 'showEvaluation'])->whereNumber('idChapitre');
    Route::post('/chapitres/{idChapitre}/evaluation/soumettre', [ParcoursChapitreController::class, 'soumettreEvaluation'])->whereNumber('idChapitre');
    Route::get('/chapitres/{idChapitre}/escape-game', [ParcoursChapitreController::class, 'escapeGame'])->whereNumber('idChapitre');
    Route::get('/defis', [EtudiantDefiController::class, 'index']);
    Route::get('/defis/{id}', [EtudiantDefiController::class, 'show'])->whereNumber('id');
    Route::post('/defis/{idDefi}/start', [TentativeController::class, 'start'])->whereNumber('idDefi');
    Route::post('/tentatives/{idTentative}/reponses', [TentativeController::class, 'storeReponse'])->whereNumber('idTentative');
    Route::post('/tentatives/{idTentative}/submit', [TentativeController::class, 'submit'])->whereNumber('idTentative');
    Route::get('/tentatives', [TentativeController::class, 'index']);
    Route::get('/tentatives/{idTentative}', [TentativeController::class, 'show'])->whereNumber('idTentative');

    // Extension Escape Game : alias clés et équipes
    Route::prefix('cles')->group(function (): void {
        Route::get('/', [CleController::class, 'index']);
        Route::post('/consommer', [CleController::class, 'consommer'])->middleware('throttle:10,1');
    });
    Route::prefix('equipes')->group(function (): void {
        Route::get('/', [EquipeController::class, 'index']);
        Route::post('/', [EquipeController::class, 'store']);
        Route::post('/rejoindre', [EquipeController::class, 'rejoindre']);
        Route::get('/{id}', [EquipeController::class, 'show'])->whereNumber('id');
        Route::delete('/{id}/quitter', [EquipeController::class, 'quitter'])->whereNumber('id');
    });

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
        Route::post('/course-chat', [ChatbotController::class, 'start'])->middleware('throttle:ai-chat');
        Route::get('/course-conversations', [ChatbotController::class, 'index']);
        Route::get('/course-conversations/{id}', [ChatbotController::class, 'show'])->whereNumber('id');
        Route::post('/course-conversations/{id}/messages', [ChatbotController::class, 'sendMessage'])->whereNumber('id')->middleware('throttle:ai-chat');
        Route::post('/course-conversations/{id}/close', [ChatbotController::class, 'close'])->whereNumber('id');

        Route::post('/companion-chat', [CompanionController::class, 'start'])->middleware('throttle:ai-chat');
        Route::get('/companion-conversations', [CompanionController::class, 'index']);
        Route::get('/companion-conversations/{id}', [CompanionController::class, 'show'])->whereNumber('id');
        Route::post('/companion-conversations/{id}/messages', [CompanionController::class, 'sendMessage'])->whereNumber('id')->middleware('throttle:ai-chat');
        Route::post('/companion-conversations/{id}/close', [CompanionController::class, 'close'])->whereNumber('id');

        Route::post('/lesson-help', [RagStudentHelpController::class, 'lessonHelp'])->middleware('throttle:ai-chat');
        Route::post('/challenge-help', [RagStudentHelpController::class, 'challengeHelp'])->middleware('throttle:ai-chat');

        Route::get('/difficulties', [DifficultyMasteryController::class, 'getDifficulties']);
        Route::get('/mastery', [DifficultyMasteryController::class, 'getMastery']);
        Route::get('/mastery/{notionId}', [DifficultyMasteryController::class, 'getMasteryForNotion'])->whereNumber('notionId');
        Route::get('/recommandations', [RecommandationController::class, 'index']);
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
