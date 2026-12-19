<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AvisUtilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserFeedbackController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'integer', 'between:1,5'],
            'commentaire' => ['nullable', 'string', 'max:1000'],
        ]);

        $feedback = AvisUtilisateur::create([
            'idUtilisateur' => $request->user()->idUtilisateur,
            'note' => $validated['note'],
            'commentaire' => isset($validated['commentaire']) && trim($validated['commentaire']) !== ''
                ? trim($validated['commentaire'])
                : null,
        ]);

        return response()->json([
            'message' => 'Merci pour votre avis.',
            'data' => ['idAvis' => $feedback->idAvis],
        ], 201);
    }

    public function index(): JsonResponse
    {
        $feedback = AvisUtilisateur::query()
            ->with('utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur')
            ->latest('created_at')
            ->limit(100)
            ->get()
            ->map(static fn (AvisUtilisateur $avis): array => [
                'idAvis' => $avis->idAvis,
                'note' => $avis->note,
                'commentaire' => $avis->commentaire,
                'createdAt' => $avis->created_at?->toIso8601String(),
                'auteur' => $avis->utilisateur
                    ? trim($avis->utilisateur->prenomUtilisateur.' '.$avis->utilisateur->nomUtilisateur)
                    : 'Utilisateur supprimé',
            ]);

        return response()->json(['data' => $feedback]);
    }
}
