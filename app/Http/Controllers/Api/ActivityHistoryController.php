<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HistoriqueActivite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityHistoryController extends Controller
{
    /**
     * Historique pour ADMIN : filtres complets + pagination.
     */
    public function adminIndex(Request $request): JsonResponse
    {
        $query = HistoriqueActivite::with(['etudiant:idUtilisateur,nomUtilisateur,prenomUtilisateur,email'])
            ->orderBy('dateActivite', 'desc');

        // Filtres optionnels
        if ($request->filled('idEtudiant')) {
            $query->where('idEtudiant', $request->integer('idEtudiant'));
        }

        if ($request->filled('idGroupe')) {
            $query->whereHas('etudiant.appartenanceActive', fn ($q) =>
                $q->where('idGroupe', $request->integer('idGroupe'))
            );
        }

        if ($request->filled('typeActivite')) {
            $query->where('typeActivite', $request->string('typeActivite'));
        }

        if ($request->filled('idSalle')) {
            $query->where('idSalle', $request->integer('idSalle'));
        }

        if ($request->filled('dateDebut')) {
            $query->where('dateActivite', '>=', $request->string('dateDebut'));
        }

        if ($request->filled('dateFin')) {
            $query->where('dateActivite', '<=', $request->string('dateFin'));
        }

        if ($request->filled('search')) {
            $query->where('descriptionActivite', 'like', '%' . $request->string('search') . '%');
        }

        $perPage = $request->integer('per_page', 25);
        $historique = $query->paginate($perPage);

        return response()->json([
            'data' => $historique->items(),
            'meta' => [
                'current_page' => $historique->currentPage(),
                'last_page' => $historique->lastPage(),
                'per_page' => $historique->perPage(),
                'total' => $historique->total(),
            ],
        ]);
    }

    /**
     * Consultation d'une activité spécifique (admin).
     */
    public function adminShow(int $id): JsonResponse
    {
        $activite = HistoriqueActivite::with([
            'etudiant:idUtilisateur,nomUtilisateur,prenomUtilisateur',
            'administrateur:idUtilisateur,nomUtilisateur,prenomUtilisateur',
            'salle:idSalle,nomSalle',
        ])->find($id);

        if (!$activite) {
            return response()->json(['message' => 'Activité introuvable.'], 404);
        }

        return response()->json(['data' => $activite]);
    }

    /**
     * Historique personnel de l'étudiant connecté avec pagination.
     */
    public function studentIndex(Request $request): JsonResponse
    {
        $etudiant = $request->user();

        $query = HistoriqueActivite::where('idEtudiant', $etudiant->idUtilisateur)
            ->orderBy('dateActivite', 'desc');

        if ($request->filled('typeActivite')) {
            $query->where('typeActivite', $request->string('typeActivite'));
        }

        if ($request->filled('dateDebut')) {
            $query->where('dateActivite', '>=', $request->string('dateDebut'));
        }

        if ($request->filled('dateFin')) {
            $query->where('dateActivite', '<=', $request->string('dateFin'));
        }

        $perPage = $request->integer('per_page', 20);
        $historique = $query->paginate($perPage);

        return response()->json([
            'data' => $historique->items(),
            'meta' => [
                'current_page' => $historique->currentPage(),
                'last_page' => $historique->lastPage(),
                'per_page' => $historique->perPage(),
                'total' => $historique->total(),
            ],
        ]);
    }
}
