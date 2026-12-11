<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExamenRequest;
use App\Http\Requests\Admin\UpdateExamenRequest;
use App\Http\Resources\Exam\AdminExamenResource;
use App\Http\Resources\Exam\SoumissionExamenResource;
use App\Models\Examen;
use App\Models\SoumissionExamen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminExamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Examen::with(['cours', 'groupe'])
            ->withCount(['questions', 'soumissions']);

        if ($request->filled('idCours')) {
            $query->where('idCours', (int) $request->idCours);
        }

        if ($request->filled('idGroupe')) {
            $query->where('idGroupe', (int) $request->idGroupe);
        }

        if ($request->filled('statutExamen')) {
            $query->where('statutExamen', $request->statutExamen);
        }

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('titreExamen', 'like', $search)
                  ->orWhere('descriptionExamen', 'like', $search);
            });
        }

        $perPage = min((int) $request->input('per_page', 15), 50);
        $examens = $query->orderBy('idExamen', 'desc')->paginate($perPage);

        return response()->json([
            'statut'  => 'succes',
            'donnees' => AdminExamenResource::collection($examens)->response()->getData(true),
        ]);
    }

    public function store(StoreExamenRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['idAdministrateur'] = $request->user()->idUtilisateur;
        $data['statutExamen']     = Examen::STATUT_BROUILLON;

        $examen = Examen::create($data);

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Examen créé avec succès en mode brouillon.',
            'donnees' => new AdminExamenResource($examen->load(['cours', 'groupe'])),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $examen = Examen::with(['cours', 'groupe', 'questions.options'])->find($id);

        if (! $examen) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non trouvé.',
            ], 404);
        }

        return response()->json([
            'statut'  => 'succes',
            'donnees' => new AdminExamenResource($examen),
        ]);
    }

    public function update(UpdateExamenRequest $request, int $id): JsonResponse
    {
        $examen = Examen::find($id);

        if (! $examen) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non trouvé.',
            ], 404);
        }

        $examen->update(array_merge($request->validated(), [
            'dateMiseAJour' => now(),
        ]));

        return response()->json([
            'statut'  => 'succes',
            'message' => 'Examen mis à jour avec succès.',
            'donnees' => new AdminExamenResource($examen->fresh(['cours', 'groupe', 'questions.options'])),
        ]);
    }

    public function publish(Request $request, int $id): JsonResponse
    {
        $examen = Examen::withCount('questions')->find($id);

        if (! $examen) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non trouvé.',
            ], 404);
        }

        $nouveauStatut = $request->input('statutExamen', Examen::STATUT_PUBLIE);
        if (! in_array($nouveauStatut, [Examen::STATUT_PUBLIE, Examen::STATUT_DESACTIVE, Examen::STATUT_BROUILLON], true)) {
            $nouveauStatut = Examen::STATUT_PUBLIE;
        }

        $examen->update([
            'statutExamen'  => $nouveauStatut,
            'dateMiseAJour' => now(),
        ]);

        return response()->json([
            'statut'  => 'succes',
            'message' => "Statut de l'examen mis à jour : {$nouveauStatut}.",
            'donnees' => new AdminExamenResource($examen),
        ]);
    }

    public function submissions(Request $request, int $id): JsonResponse
    {
        $examen = Examen::find($id);

        if (! $examen) {
            return response()->json([
                'statut'  => 'erreur',
                'message' => 'Examen non trouvé.',
            ], 404);
        }

        $query = SoumissionExamen::with(['etudiant', 'reponses.question'])
            ->where('idExamen', $id);

        if ($request->filled('statutSoumission')) {
            $query->where('statutSoumission', $request->statutSoumission);
        }

        $perPage = min((int) $request->input('per_page', 20), 50);
        $soumissions = $query->orderBy('idSoumission', 'desc')->paginate($perPage);

        return response()->json([
            'statut'  => 'succes',
            'donnees' => SoumissionExamenResource::collection($soumissions)->response()->getData(true),
        ]);
    }
}
