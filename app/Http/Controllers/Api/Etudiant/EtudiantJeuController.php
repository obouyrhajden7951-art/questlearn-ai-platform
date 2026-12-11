<?php

namespace App\Http\Controllers\Api\Etudiant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Etudiant\ChoisirPersonnageRequest;
use App\Http\Resources\Admin\PersonnageIAResource;
use App\Http\Resources\Etudiant\ChoixPersonnageResource;
use App\Services\EtudiantJeuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EtudiantJeuController extends Controller
{
    public function __construct(
        protected EtudiantJeuService $jeuService
    ) {}

    /**
     * Consulter mon parcours actif et la progression par salle de jeu.
     */
    public function monParcours(Request $request): JsonResponse
    {
        $data = $this->jeuService->getMonParcours($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Parcours du joueur récupéré avec succès.',
            'data' => $data,
        ]);
    }

    /**
     * Liste des personnages IA disponibles.
     */
    public function personnages(Request $request): JsonResponse
    {
        $personnages = $this->jeuService->getPersonnagesDisponibles();

        return response()->json([
            'success' => true,
            'message' => 'Personnages IA disponibles récupérés avec succès.',
            'data' => PersonnageIAResource::collection($personnages),
        ]);
    }

    /**
     * Choisir définitivement son personnage IA (une seule fois).
     */
    public function choisirPersonnage(ChoisirPersonnageRequest $request): JsonResponse
    {
        $choix = $this->jeuService->choisirPersonnage(
            $request->user(),
            (int) $request->input('idPersonnage')
        );

        return response()->json([
            'success' => true,
            'message' => 'Votre personnage IA a été choisi définitivement.',
            'data' => new ChoixPersonnageResource($choix),
        ], 201);
    }

    /**
     * Consulter le personnage IA déjà choisi par l'étudiant.
     */
    public function monPersonnage(Request $request): JsonResponse
    {
        $personnage = $this->jeuService->getMonPersonnage($request->user());

        if (!$personnage) {
            return response()->json([
                'success' => true,
                'message' => "Vous n'avez pas encore choisi de personnage IA.",
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Personnage IA choisi récupéré avec succès.',
            'data' => new PersonnageIAResource($personnage),
        ]);
    }
}
