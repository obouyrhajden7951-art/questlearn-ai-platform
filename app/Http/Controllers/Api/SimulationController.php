<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\{Chapitre, SalleJeu, Simulation, SimulationAttempt};
use App\Services\Simulation\GameTemplateRegistry;
use App\Services\EtudiantGroupeAccesService;
use App\Services\Simulation\SimulationService;
use Illuminate\Http\{JsonResponse, Request};

class SimulationController extends Controller
{
    public function __construct(private SimulationService $service) {}

    // ---- Admin ----
    public function templates(): JsonResponse
    {
        return response()->json(['data' => collect(GameTemplateRegistry::all())->map(fn ($t) => [
            'id' => $t->id(), 'label' => $t->label(), 'description' => $t->description(), 'manual' => $t->manual(),
        ])->values()]);
    }

    public function chapitres(): JsonResponse
    {
        $chapitres = Chapitre::with('cours:idCours,titreCours')->orderBy('idCours')->orderBy('ordreChapitre')
            ->get(['idChapitre', 'idCours', 'titreChapitre']);
        $salles = SalleJeu::whereIn('idChapitre', $chapitres->pluck('idChapitre'))->orderBy('ordreSalleJeu')
            ->get(['idSalle', 'nomSalle', 'idChapitre'])->groupBy('idChapitre');

        return response()->json(['data' => $chapitres->map(fn ($c) => $c->toArray() + [
            'salles' => ($salles->get($c->idChapitre) ?? collect())->map->only(['idSalle', 'nomSalle'])->values(),
        ])]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Simulation::query();
        $request->filled('idSalle') ? $query->where('idSalle', (int) $request->query('idSalle')) : $query->where('idChapitre', (int) $request->query('idChapitre'));

        return response()->json(['data' => $query->orderByDesc('id')->limit(20)->get(['id', 'idChapitre', 'idSalle', 'titre', 'template_id', 'status', 'created_at'])]);
    }

    public function generate(Request $request): JsonResponse
    {
        $data = $this->validateContext($request);
        try {
            $sim = $this->service->generate(Chapitre::findOrFail($data['idChapitre']), $request->user(), $data['template'], $data['idSalle'] ?? null);
        } catch (\App\Exceptions\AIProviderException|\App\Services\AI\CloudflareAIException $e) {
            report($e);

            return response()->json(['message' => 'IA indisponible : ' . $e->getMessage()], 502);
        }

        return response()->json(['data' => $sim], 201);
    }

    /** Propose un contenu à l'éditeur manuel sans rien enregistrer. */
    public function suggest(Request $request): JsonResponse
    {
        $data = $this->validateContext($request);
        try {
            $d = $this->service->draft(Chapitre::findOrFail($data['idChapitre']), $data['template']);
        } catch (\App\Exceptions\AIProviderException|\App\Services\AI\CloudflareAIException $e) {
            report($e);

            return response()->json(['message' => 'IA indisponible : ' . $e->getMessage()], 502);
        }

        return response()->json(['data' => $d]);
    }

    /** Jeu saisi à la main par l'admin. */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateContext($request) + $request->validate([
            'titre' => 'required|string|max:200', 'description' => 'nullable|string|max:500',
            'configuration' => 'required|array', 'publish' => 'boolean',
        ]);
        $sim = $this->service->createManual(
            Chapitre::findOrFail($data['idChapitre']), $data['idSalle'] ?? null, $request->user(), $data['template'],
            $data['titre'], $data['description'] ?? null, $data['configuration'], (bool) ($data['publish'] ?? false),
        );

        return response()->json(['data' => $sim], 201);
    }

    public function update(Request $request, Simulation $simulation): JsonResponse
    {
        $data = $request->validate(['titre' => 'required|string|max:200', 'description' => 'nullable|string|max:500', 'configuration' => 'required|array']);

        return response()->json(['data' => $this->service->updateManual($simulation, $data['titre'], $data['description'] ?? null, $data['configuration'])]);
    }

    /** @return array{idChapitre: int, idSalle?: int|null, template: string} */
    private function validateContext(Request $request): array
    {
        $data = $request->validate([
            'idChapitre' => 'required|integer|exists:chapitre,idChapitre',
            'idSalle' => 'nullable|integer|exists:salle_jeu,idSalle',
            'template' => 'required|string|in:' . implode(',', array_keys(GameTemplateRegistry::all())),
        ]);
        if (! empty($data['idSalle'])) {
            abort_unless(SalleJeu::where('idSalle', $data['idSalle'])->where('idChapitre', $data['idChapitre'])->exists(), 422, 'Cette salle n’appartient pas à ce chapitre.');
        }

        return $data;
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
        abort_unless($simulation->status === 'APPROVED', 422, 'Statut requis : APPROVED.');

        return response()->json(['data' => $this->service->publish($simulation)]);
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

        return response()->json(['data' => $query->orderBy('id')->get(['id', 'idChapitre', 'idSalle', 'titre', 'description', 'template_id'])]);
    }

    public function showForStudent(Request $request, int $id, EtudiantGroupeAccesService $acces): JsonResponse
    {
        $s = $this->published($request, $id, $acces);

        return response()->json(['data' => $s->only(['id', 'titre', 'description', 'template_id']) + [
            'configuration' => GameTemplateRegistry::get($s->template_id)->studentView($s->configuration) + ['objectifs' => $s->configuration['objectifs'] ?? []],
        ]]);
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
        $answers = $request->validate(GameTemplateRegistry::get($sim->template_id)->answerRules($sim->configuration))['answers'];
        [$done, $flags] = $this->service->complete($a, $sim, array_values($answers));

        return response()->json(['data' => ['score' => (float) $done->score, 'etoilesObtenues' => $done->stars, 'details' => $flags]]);
    }

    private function published(Request $request, int $id, EtudiantGroupeAccesService $acces): Simulation
    {
        $s = Simulation::where('status', 'PUBLISHED')->findOrFail($id);
        abort_unless($acces->getGroupeActifCoherent($request->user())?->idCours === $s->idCours, 403, 'Cours non accessible.');

        return $s;
    }
}
