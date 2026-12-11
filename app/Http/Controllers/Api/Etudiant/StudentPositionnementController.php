<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Etudiant\SubmitPositioningTestRequest;
use App\Http\Resources\Positionnement\ResultatPositionnementResource;
use App\Http\Resources\Positionnement\TestPositionnementResource;
use App\Models\ResultatPositionnement;
use App\Models\TestPositionnement;
use App\Services\Positionnement\PositionnementCorrectionService;
use App\Services\EtudiantGroupeAccesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class StudentPositionnementController extends Controller
{
    public function __construct(protected EtudiantGroupeAccesService $groupeAccesService) {}

    /**
     * Consulter le test de positionnement associé au groupe actif de l'étudiant.
     */
    public function currentGroupTest(Request $request): JsonResponse
    {
        $etudiant = $request->user();
        $groupeActuel = $this->groupeAccesService->getGroupeActifCoherent($etudiant);

        if (!$groupeActuel) {
            return response()->json([
                'message' => 'Vous n\'êtes actuellement inscrit dans aucun groupe actif.',
            ], 422);
        }

        $query = TestPositionnement::with(['groupe', 'cours', 'questions.options'])
            ->where('idGroupe', $groupeActuel->idGroupe)
            ->where('idCours', $groupeActuel->idCours);
        if (Schema::hasColumn('test_positionnement', 'statutTestPositionnement')) {
            $query->where('statutTestPositionnement', TestPositionnement::STATUT_PUBLIE);
        }
        $test = $query->latest('idTest')->first();

        if (!$test) {
            return response()->json([
                'message' => 'Aucun test de positionnement n\'est actuellement disponible pour votre groupe.',
            ], 404);
        }

        // Vérifier si l'étudiant l'a déjà passé
        $dejaPasse = ResultatPositionnement::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idTest', $test->idTest)
            ->first();

        return response()->json([
            'deja_passe' => $dejaPasse !== null,
            'dernier_resultat_id' => $dejaPasse?->idResultat,
            'data' => new TestPositionnementResource($test),
        ]);
    }

    /**
     * Consulter un test spécifique (accès sécurisé au groupe de l'étudiant).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $etudiant = $request->user();
        $test = TestPositionnement::with(['groupe', 'cours', 'questions.options'])->find($id);

        if (!$test || ! $this->isPublished($test)) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        // Contrôle d'isolation de groupe : l'étudiant doit appartenir au groupe du test
        $groupeActuel = $this->groupeAccesService->getGroupeActifCoherent($etudiant);
        if (!$groupeActuel
            || (int) $groupeActuel->idGroupe !== (int) $test->idGroupe
            || (int) $groupeActuel->idCours !== (int) $test->idCours) {
            return response()->json([
                'message' => 'Accès interdit : ce test n\'est pas attribué à votre groupe actif.',
            ], 403);
        }

        $dejaPasse = ResultatPositionnement::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idTest', $test->idTest)
            ->first();

        return response()->json([
            'deja_passe' => $dejaPasse !== null,
            'dernier_resultat_id' => $dejaPasse?->idResultat,
            'data' => new TestPositionnementResource($test),
        ]);
    }

    /**
     * Soumettre ses réponses et obtenir la correction côté serveur.
     */
    public function submit(
        SubmitPositioningTestRequest $request,
        int $id,
        PositionnementCorrectionService $correctionService
    ): JsonResponse {
        $etudiant = $request->user();
        $test = TestPositionnement::find($id);

        if (!$test || ! $this->isPublished($test)) {
            return response()->json(['message' => 'Test de positionnement introuvable.'], 404);
        }

        // Contrôle d'appartenance au groupe
        $groupeActuel = $this->groupeAccesService->getGroupeActifCoherent($etudiant);
        if (!$groupeActuel
            || (int) $groupeActuel->idGroupe !== (int) $test->idGroupe
            || (int) $groupeActuel->idCours !== (int) $test->idCours) {
            return response()->json([
                'message' => 'Accès interdit : vous ne pouvez pas soumettre de réponses pour un test étranger à votre groupe.',
            ], 403);
        }

        try {
            $resultat = $correctionService->corriger(
                $test,
                $etudiant,
                $request->validated('reponses')
            );

            return response()->json([
                'message' => 'Test de positionnement complété avec succès.',
                'data' => new ResultatPositionnementResource($resultat),
            ], 201, [], JSON_PRESERVE_ZERO_FRACTION);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Consulter ses résultats de tests de positionnement.
     */
    public function myResults(Request $request): JsonResponse
    {
        $etudiant = $request->user();

        $resultats = ResultatPositionnement::with(['test.groupe', 'test.cours'])
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->orderBy('datePassage', 'desc')
            ->get();

        return response()->json([
            'data' => ResultatPositionnementResource::collection($resultats),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Consulter le détail d'un résultat personnel.
     */
    public function showResult(Request $request, int $id): JsonResponse
    {
        $etudiant = $request->user();
        $resultat = ResultatPositionnement::with(['test.questions', 'reponses.question', 'reponses.option'])
            ->find($id);

        if (!$resultat) {
            return response()->json(['message' => 'Résultat introuvable.'], 404);
        }

        // Isolation : un étudiant ne peut consulter que ses propres résultats
        if ($resultat->idUtilisateur !== $etudiant->idUtilisateur) {
            return response()->json(['message' => 'Accès interdit à ce résultat.'], 403);
        }

        return response()->json([
            'data' => new ResultatPositionnementResource($resultat),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * Un test non publié est invisible pour les étudiants. Si la colonne de
     * statut n'existe pas encore (base principale non migrée), comportement
     * historique conservé : le test reste visible.
     */
    private function isPublished(TestPositionnement $test): bool
    {
        return ! Schema::hasColumn('test_positionnement', 'statutTestPositionnement')
            || $test->isPublie();
    }
}
