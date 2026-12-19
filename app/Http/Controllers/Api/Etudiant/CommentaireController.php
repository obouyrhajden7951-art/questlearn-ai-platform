<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Models\CommentaireUtilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Barre de commentaires des utilisateurs (fin de page étudiant).
 * Les commentaires sont publiés immédiatement sous le nom de leur auteur connecté.
 */
class CommentaireController extends Controller
{
    public function index(): JsonResponse
    {
        if (! Schema::hasTable('commentaire_utilisateur')) {
            return response()->json(['data' => []]);
        }

        $commentaires = CommentaireUtilisateur::with('utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur')
            ->latest('idCommentaire')
            ->limit(20)
            ->get()
            ->map(fn (CommentaireUtilisateur $commentaire): array => $this->serialize($commentaire));

        return response()->json(['data' => $commentaires]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! Schema::hasTable('commentaire_utilisateur')) {
            return response()->json([
                'message' => 'Les commentaires ne sont pas encore configurés sur ce serveur.',
            ], 503);
        }

        $validated = $request->validate([
            'contenu' => ['required', 'string', 'max:500'],
        ], [
            'contenu.required' => 'Le commentaire ne peut pas être vide.',
            'contenu.max' => 'Le commentaire ne peut pas dépasser 500 caractères.',
        ]);

        $commentaire = CommentaireUtilisateur::create([
            'idUtilisateur' => $request->user()->idUtilisateur,
            'contenu' => trim($validated['contenu']),
        ])->load('utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur');

        return response()->json([
            'message' => 'Commentaire publié.',
            'data' => $this->serialize($commentaire),
        ], 201);
    }

    /** @return array<string, mixed> */
    private function serialize(CommentaireUtilisateur $commentaire): array
    {
        return [
            'idCommentaire' => $commentaire->idCommentaire,
            'contenu' => $commentaire->contenu,
            'created_at' => $commentaire->created_at?->toIso8601String(),
            'auteur' => $commentaire->utilisateur ? [
                'idUtilisateur' => $commentaire->utilisateur->idUtilisateur,
                'nom' => $commentaire->utilisateur->nomUtilisateur,
                'prenom' => $commentaire->utilisateur->prenomUtilisateur,
            ] : null,
        ];
    }
}
