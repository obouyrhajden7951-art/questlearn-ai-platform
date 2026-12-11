<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cours;
use App\Services\CoursImageCouvertureService;
use App\Services\EtudiantCoursService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Affichage authentifié des images de couverture des cours.
 * GET /api/cours/{id}/image-couverture (auth:sanctum + active, sans
 * restriction de rôle : la règle métier est vérifiée ici).
 *
 * - ADMIN : tout cours.
 * - ETUDIANT : uniquement le cours publié de son groupe actif
 *   (même règle que EtudiantCoursService::verifyCourseAccess).
 * Le fichier transite par le disque privé ; aucun chemin physique
 * n'est exposé au client.
 */
class ImageCouvertureController extends Controller
{
    public function __construct(
        private readonly CoursImageCouvertureService $images,
        private readonly EtudiantCoursService $etudiantCours,
    ) {}

    public function show(Request $request, int $id): BinaryFileResponse
    {
        $user = $request->user();

        if ($user->role === 'ETUDIANT') {
            $cours = $this->etudiantCours->verifyCourseAccess($id, $user);
        } elseif ($user->role === 'ADMIN') {
            $cours = Cours::findOrFail($id);
        } else {
            abort(403, 'Accès refusé.');
        }

        return $this->images->fichier($cours);
    }
}
