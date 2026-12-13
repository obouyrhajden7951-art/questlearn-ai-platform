<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Chapitre, Simulation, SimulationAttempt};
use App\Services\EtudiantGroupeAccesService;
use App\Services\Simulation\SimulationService;
use Illuminate\Http\{JsonResponse, Request};

class SimulationController extends Controller
{
    public function __construct(private SimulationService $service) {}

    // ---- Admin ----
    public function chapitres(): JsonResponse
    {
        return response()->json(['data' => Chapitre::with('cours:idCours,titreCours')->orderBy('idCours')->orderBy('ordreChapitre')
            ->get(['idChapitre', 'idCours', 'titreChapitre'])]);
    }

    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate(['idChapitre' => 'required|integer|exists:chapitre,idChapitre']);
        try {
            $sim = $this->service->generate(Chapitre::findOrFail($data['idChapitre']), $request->user());
        } catch (\App\Exceptions\AIProviderException|\App\Services\AI\CloudflareAIException $e) {
            // Messages déjà rédigés pour l'utilisateur, sans clé ni secret.
            report($e);

            return response()->json(['message' => 'IA indisponible : ' . $e->getMessage()], 502);
        }

        return response()->json(['data' => $sim], 201);
    }

    public function show(Simulation $simulation): JsonResponse
    {
        return response()->json(['data' => $simulation]);
    }

    public function approve(Simulation $simulation): JsonResponse
    {
        return $this->move($simulation, 'NEEDS_REVIEW', 'APPROVED');
    }

    public function publish(Simulation $simulation): JsonResponse
    {
        return $this->move($simulation, 'APPROVED', 'PUBLISHED');
    }

    private function move(Simulation $s, string $from, string $to): JsonResponse
    {
        abort_unless($s->status === $from, 422, "Statut requis : {$from}.");
        $s->update(['status' => $to]);

        return response()->json(['data' => $s]);
    }

    // ---- Étudiant ----
    public function indexForStudent(Request $request, EtudiantGroupeAccesService $acces): JsonResponse
    {
        $idCours = $acces->getGroupeActifCoherent($request->user())?->idCours;
        if (! $idCours) {
            return response()->json(['data' => []]);
        }

        $query = Simulation::where('status', 'PUBLISHED')->where('idCours', $idCours);
        if ($request->filled('idChapitre')) {
            $query->where('idChapitre', (int) $request->query('idChapitre'));
        }

        return response()->json(['data' => $query->orderBy('id')->get(['id', 'idChapitre', 'titre', 'description', 'template_id'])]);
    }

    public function showForStudent(Request $request, int $id, EtudiantGroupeAccesService $acces): JsonResponse
    {
        $s = $this->published($request, $id, $acces);

        return response()->json(['data' => $s->only(['id', 'titre', 'description', 'template_id', 'configuration'])]);
    }

    public function start(Request $request, int $id, EtudiantGroupeAccesService $acces): JsonResponse
    {
        $s = $this->published($request, $id, $acces);
        $a = SimulationAttempt::create(['simulation_id' => $s->id, 'idUtilisateur' => $request->user()->idUtilisateur]);

        return response()->json(['data' => ['idAttempt' => $a->id]], 201);
    }

    public function complete(Request $request, int $attempt): JsonResponse
    {
        $a = SimulationAttempt::where('idUtilisateur', $request->user()->idUtilisateur)->findOrFail($attempt);
        abort_unless($a->status === 'IN_PROGRESS', 422, 'Tentative déjà terminée.');
        $sim = Simulation::where('status', 'PUBLISHED')->findOrFail($a->simulation_id);
        $n = count($sim->configuration['targets']);
        $answers = $request->validate(['answers' => "required|array|size:{$n}", 'answers.*' => 'required|string|regex:/^[01]{1,16}$/'])['answers'];
        $done = $this->service->complete($a, $sim, array_values($answers));

        return response()->json(['data' => ['score' => (float) $done->score, 'etoilesObtenues' => $done->stars]]);
    }

    private function published(Request $request, int $id, EtudiantGroupeAccesService $acces): Simulation
    {
        $s = Simulation::where('status', 'PUBLISHED')->findOrFail($id);
        abort_unless($acces->getGroupeActifCoherent($request->user())?->idCours === $s->idCours, 403, 'Cours non accessible.');

        return $s;
    }
}
