<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CodeAccesCours;
use App\Services\AccessCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccessCodeController extends Controller
{
    public function __construct(
        private readonly AccessCodeService $accessCodeService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $idCours = $request->filled('idCours') ? (int) $request->input('idCours') : null;
        $idGroupe = $request->filled('idGroupe') ? (int) $request->input('idGroupe') : null;

        $codes = $this->accessCodeService->listerCodes($idCours, $idGroupe);

        return response()->json([
            'codes' => $codes->map(fn (CodeAccesCours $c) => $this->formatCode($c)),
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idCours' => ['required', 'integer', 'exists:cours,idCours'],
            'idGroupe' => ['nullable', 'integer', 'exists:groupe,idGroupe'],
            'libelle' => ['nullable', 'string', 'max:150'],
            'dateExpiration' => ['nullable', 'date'],
            'maxUtilisations' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'codePersonnalise' => ['nullable', 'string', 'min:4', 'max:40'],
            'activerProtectionCours' => ['sometimes', 'boolean'],
        ]);

        $result = $this->accessCodeService->genererCode((int) $validated['idCours'], $request->user(), $validated);

        return response()->json([
            'message' => 'Code d’accès généré avec succès. Conservez-le précieusement : il ne sera plus affiché en clair.',
            'codeEnClair' => $result['plainCode'],
            'codeAcces' => $this->formatCode($result['codeAcces']),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'libelle' => ['nullable', 'string', 'max:150'],
            'estActif' => ['sometimes', 'boolean'],
            'dateExpiration' => ['nullable', 'date'],
            'maxUtilisations' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $updated = $this->accessCodeService->modifierCode($id, $validated);

        return response()->json([
            'message' => 'Code d’accès mis à jour.',
            'codeAcces' => $this->formatCode($updated),
        ], 200);
    }

    public function renew(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'dateExpiration' => ['nullable', 'date'],
            'maxUtilisations' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $result = $this->accessCodeService->renouvelerCode($id, $validated);

        return response()->json([
            'message' => 'Code d’accès renouvelé. L’ancien code est désormais invalide.',
            'codeEnClair' => $result['plainCode'],
            'codeAcces' => $this->formatCode($result['codeAcces']),
        ], 200);
    }

    public function deactivate(int $id): JsonResponse
    {
        $updated = $this->accessCodeService->desactiverCode($id);

        return response()->json([
            'message' => 'Code d’accès désactivé.',
            'codeAcces' => $this->formatCode($updated),
        ], 200);
    }

    public function usages(int $id): JsonResponse
    {
        $usages = $this->accessCodeService->getUtilisations($id);

        return response()->json([
            'utilisations' => $usages->map(fn ($u) => [
                'idUtilisationCode' => $u->idUtilisationCode,
                'dateUtilisation' => $u->dateUtilisation?->toISOString(),
                'etudiant' => $u->utilisateur ? [
                    'idUtilisateur' => $u->utilisateur->idUtilisateur,
                    'nomComplet' => trim($u->utilisateur->prenomUtilisateur.' '.$u->utilisateur->nomUtilisateur),
                    'email' => $u->utilisateur->email,
                ] : null,
                'groupe' => $u->groupe ? [
                    'idGroupe' => $u->groupe->idGroupe,
                    'nomGroupe' => $u->groupe->nomGroupe,
                ] : null,
            ]),
        ], 200);
    }

    /** @return array<string, mixed> */
    private function formatCode(CodeAccesCours $c): array
    {
        return [
            'idCodeAcces' => $c->idCodeAcces,
            'idCours' => $c->idCours,
            'idGroupe' => $c->idGroupe,
            'prefixeCode' => $c->prefixeCode,
            'libelle' => $c->libelle,
            'estActif' => (bool) $c->estActif,
            'estExpire' => $c->isExpired(),
            'dateExpiration' => $c->dateExpiration?->toISOString(),
            'maxUtilisations' => $c->maxUtilisations,
            'nbUtilisations' => $c->nbUtilisations,
            'dateCreation' => $c->dateCreation?->toISOString(),
            'cours' => $c->relationLoaded('cours') && $c->cours ? [
                'idCours' => $c->cours->idCours,
                'titreCours' => $c->cours->titreCours,
            ] : null,
            'groupe' => $c->relationLoaded('groupe') && $c->groupe ? [
                'idGroupe' => $c->groupe->idGroupe,
                'nomGroupe' => $c->groupe->nomGroupe,
            ] : null,
        ];
    }
}
