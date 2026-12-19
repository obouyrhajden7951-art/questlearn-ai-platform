<?php

namespace App\Services\AI\Analysis;

use App\Exceptions\AIProviderException;
use App\Models\DifficulteEtudiant;
use App\Models\MaitriseNotion;
use App\Models\ProgressionEtudiant;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Services\AI\DifficultyTrackingService;
use Illuminate\Support\Facades\Log;
use App\Services\AI\CloudflareAIClient;

class AIAnalysisService
{
    protected AIProviderInterface $provider;
    protected AIAnalysisRepository $repository;
    protected ?DifficultyTrackingService $difficultyService;

    public function __construct(
        ?AIProviderInterface $provider = null,
        ?AIAnalysisRepository $repository = null,
        ?DifficultyTrackingService $difficultyService = null
    ) {
        $this->repository = $repository ?? new AIAnalysisRepository();
        $this->difficultyService = $difficultyService;

        if ($provider) {
            $this->provider = $provider;
        } else {
            // Résolution dynamique du fournisseur selon .env et configuration
            $driver = config('services.ai.provider', env('AI_PROVIDER', 'gemini'));

            if (app()->environment('testing')) {
                $this->provider = new MockAnalysisProvider();
            } elseif ($driver === 'openai') {
                $this->provider = new OpenAIAnalysisAdapter();
            } elseif ($driver === 'gemini') {
                $this->provider = new GeminiAnalysisAdapter();
            } elseif ($driver === 'cloudflare') {
                $this->provider = new CloudflareAnalysisAdapter(app(CloudflareAIClient::class));
            } else {
                throw new AIProviderException("Le fournisseur d'analyse IA « {$driver} » n'est pas pris en charge.");
            }
        }
    }

    public function setProvider(AIProviderInterface $provider): self
    {
        $this->provider = $provider;
        return $this;
    }

    public function getProvider(): AIProviderInterface
    {
        return $this->provider;
    }

    public function getRepository(): AIAnalysisRepository
    {
        return $this->repository;
    }

    /**
     * Extraire et structurer les données pédagogiques réelles d'un étudiant.
     *
     * @param Utilisateur $etudiant
     * @return array<string, mixed>
     */
    public function collectStudentPedagogicalData(Utilisateur $etudiant): array
    {
        // 1. Groupes de l'étudiant
        $groupes = $etudiant->groupes()->pluck('nomGroupe')->toArray();

        // 2. Progression
        $progressions = ProgressionEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)->get();
        $totalEtapes = $progressions->count();
        $etapesValidees = $progressions->where('statutEtape', 'VALIDEE')->count();
        $pourcentageGlobal = $totalEtapes > 0 ? round(($etapesValidees / $totalEtapes) * 100, 1) : 0;

        // 3. Tentatives aux défis
        $tentatives = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with(['defi'])
            ->orderBy('dateDebutTentative', 'desc')
            ->get();

        $totalTentatives = $tentatives->count();
        $reussies = $tentatives->where('statutTentative', 'TERMINEE')->count();
        $echouees = $tentatives->where('statutTentative', 'ABANDONNEE')->count();
        $tempsMoyen = $totalTentatives > 0 ? round($tentatives->avg('tempsPasseSecondes') ?: 0) : 0;
        $scoreMoyen = $totalTentatives > 0 ? round($tentatives->avg('scoreObtenu') ?: 0, 1) : 0;

        $dernieresTentatives = $tentatives->take(10)->map(function ($t) {
            return [
                'defi' => $t->defi ? $t->defi->titreDefi : "Défi #{$t->idDefi}",
                'score' => $t->scoreObtenu,
                'statut' => $t->statutTentative,
                'temps_secondes' => $t->tempsPasseSecondes,
                'date' => $t->dateDebutTentative ? $t->dateDebutTentative->toDateTimeString() : null,
            ];
        })->toArray();

        // 4. Difficultés détectées
        $difficultes = DifficulteEtudiant::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with(['notion'])
            ->get()
            ->map(function ($d) {
                return [
                    'notion' => $d->notion ? $d->notion->nomNotion : "Notion #{$d->idNotion}",
                    'description' => $d->descriptionDifficulteEtudiant,
                    'niveau' => $d->niveauDifficulte,
                    'occurrences' => $d->nombreOccurrences,
                    'statut' => $d->statutDifficulteEtudiant,
                ];
            })->toArray();

        // 5. Maîtrise des notions
        $maitrises = MaitriseNotion::where('idUtilisateur', $etudiant->idUtilisateur)
            ->with(['notion'])
            ->get()
            ->map(function ($m) {
                return [
                    'nom_notion' => $m->notion ? $m->notion->nomNotion : "Notion #{$m->idNotion}",
                    'niveau' => $m->niveauMaitrise,
                    'score_moyen' => (float) $m->scoreMoyen,
                ];
            })->toArray();

        return [
            'etudiant' => [
                'id' => $etudiant->idUtilisateur,
                'nom' => $etudiant->nomUtilisateur,
                'prenom' => $etudiant->prenomUtilisateur,
                'email' => $etudiant->email,
                'groupes' => $groupes,
                'date_inscription' => $etudiant->dateCreationCompte ? $etudiant->dateCreationCompte->toDateTimeString() : null,
            ],
            'progression' => [
                'etapes_total' => $totalEtapes,
                'etapes_validees' => $etapesValidees,
                'pourcentage_global' => $pourcentageGlobal,
            ],
            'evaluations' => [
                'total_tentatives' => $totalTentatives,
                'tentatives_reussies' => $reussies,
                'tentatives_echouees' => $echouees,
                'score_moyen' => $scoreMoyen,
                'temps_moyen_secondes' => $tempsMoyen,
                'historique_recent' => $dernieresTentatives,
            ],
            'difficultes_detectees' => $difficultes,
            'maitrise_notions' => $maitrises,
        ];
    }

    /**
     * Construire le prompt système d'analyse pédagogique.
     */
    public function buildSystemPrompt(): string
    {
        return <<<PROMPT
Tu es l'assistant pédagogique expert de la plateforme QuestLearn AI, spécialisé dans l'analyse cognitive, la didactique de l'informatique et la remédiation personnalisée.

Ta mission est d'évaluer les résultats d'un étudiant à partir des données académiques réelles transmises par l'enseignant.

RÈGLES DÉONTOLOGIQUES ET FORMAT :
1. Reste strictement objectif et base-toi UNIQUEMENT sur les données fournies. N'invente aucun échec ni aucune réussite.
2. Distingue les observations factuelles des hypothèses pédagogiques.
3. Ne pose jamais de diagnostic psychologique ou médical.
4. Si les données sont incomplètes ou insuffisantes (ex: 0 ou peu de tentatives), explicite-le dans "data_limitations".
5. Réponds OBLIGATOIREMENT sous la forme d'un objet JSON strict avec exactement la structure suivante :
{
  "summary": "Résumé global clair et bienveillant pour l'enseignant",
  "performance_level": "AVANCE | BON | MOYEN | EN_DIFFICULTE | CRITIQUE | NON_EVALUABLE",
  "mastered_concepts": ["concept 1", "concept 2"],
  "weak_concepts": ["lacune 1", "lacune 2"],
  "recurring_errors": ["erreur récurrente identifiée 1"],
  "learning_difficulties": ["difficulté méthodologique ou conceptuelle"],
  "recommendations": ["action concrète 1", "action concrète 2"],
  "chapters_to_review": ["chapitre ou thématique 1"],
  "suggested_difficulty": "FACILE | MOYENNE | DIFFICILE",
  "confidence": 0.95,
  "data_limitations": ["remarque sur la représentativité de l'échantillon"]
}
PROMPT;
    }

    /**
     * Déclencher une analyse pédagogique complète d'un étudiant.
     *
     * @param Utilisateur $etudiant
     * @param Utilisateur $adminUtilisateur
     * @param bool $forceMock
     * @return array<string, mixed>
     */
    public function analyzeStudent(Utilisateur $etudiant, Utilisateur $adminUtilisateur, bool $forceMock = false): array
    {
        if ($forceMock && ! app()->environment(['local', 'testing'])) {
            throw new AIProviderException('Le mode de simulation IA est désactivé hors des environnements local et de test.');
        }

        $startTime = microtime(true);
        $data = $this->collectStudentPedagogicalData($etudiant);
        $prompt = $this->buildSystemPrompt();

        $activeProvider = $this->provider;
        if ($forceMock) {
            $activeProvider = new MockAnalysisProvider();
        }

        try {
            $rawAnalysis = $activeProvider->analyze($prompt, $data);
            $durationSeconds = round(microtime(true) - $startTime, 2);

            // Validation de structure minimale
            $validatedAnalysis = $this->validateAndNormalizeAnalysis($rawAnalysis);

            // Enregistrement dans l'historique persistant
            $record = $this->repository->save([
                'student_id' => $etudiant->idUtilisateur,
                'student_name' => trim($etudiant->prenomUtilisateur . ' ' . $etudiant->nomUtilisateur),
                'student_email' => $etudiant->email,
                'admin_id' => $adminUtilisateur->idUtilisateur,
                'admin_name' => trim($adminUtilisateur->prenomUtilisateur . ' ' . $adminUtilisateur->nomUtilisateur),
                'provider' => $activeProvider->getProviderName(),
                'model' => $activeProvider->getModelName(),
                'status' => 'TERMINEE',
                'duration_seconds' => $durationSeconds,
                'pedagogical_data_snapshot' => $data,
                'analysis' => $validatedAnalysis,
            ]);

            return $record;
        } catch (\Throwable $e) {
            $durationSeconds = round(microtime(true) - $startTime, 2);
            Log::error('Échec de l\'analyse IA pour l\'étudiant #' . $etudiant->idUtilisateur, [
                'error' => $e->getMessage(),
            ]);

            // Enregistrer l'échec dans l'historique pour traçabilité
            $record = $this->repository->save([
                'student_id' => $etudiant->idUtilisateur,
                'student_name' => trim($etudiant->prenomUtilisateur . ' ' . $etudiant->nomUtilisateur),
                'student_email' => $etudiant->email,
                'admin_id' => $adminUtilisateur->idUtilisateur,
                'admin_name' => trim($adminUtilisateur->prenomUtilisateur . ' ' . $adminUtilisateur->nomUtilisateur),
                'provider' => $activeProvider->getProviderName(),
                'model' => $activeProvider->getModelName(),
                'status' => 'ECHEC',
                'error_message' => $e->getMessage(),
                'duration_seconds' => $durationSeconds,
                'pedagogical_data_snapshot' => $data,
                'analysis' => null,
            ]);

            throw $e;
        }
    }

    /**
     * Valider et normaliser la réponse JSON fournie par le modèle.
     */
    protected function validateAndNormalizeAnalysis(array $raw): array
    {
        return [
            'summary' => (string) ($raw['summary'] ?? "Analyse pédagogique générée pour l'étudiant."),
            'performance_level' => in_array($raw['performance_level'] ?? '', ['AVANCE', 'BON', 'MOYEN', 'EN_DIFFICULTE', 'CRITIQUE', 'NON_EVALUABLE'], true)
                ? $raw['performance_level']
                : 'MOYEN',
            'mastered_concepts' => is_array($raw['mastered_concepts'] ?? null) ? $raw['mastered_concepts'] : [],
            'weak_concepts' => is_array($raw['weak_concepts'] ?? null) ? $raw['weak_concepts'] : [],
            'recurring_errors' => is_array($raw['recurring_errors'] ?? null) ? $raw['recurring_errors'] : [],
            'learning_difficulties' => is_array($raw['learning_difficulties'] ?? null) ? $raw['learning_difficulties'] : [],
            'recommendations' => is_array($raw['recommendations'] ?? null) ? $raw['recommendations'] : [],
            'chapters_to_review' => is_array($raw['chapters_to_review'] ?? null) ? $raw['chapters_to_review'] : [],
            'suggested_difficulty' => in_array($raw['suggested_difficulty'] ?? '', ['FACILE', 'MOYENNE', 'DIFFICILE'], true)
                ? $raw['suggested_difficulty']
                : 'MOYENNE',
            'confidence' => is_numeric($raw['confidence'] ?? null) ? (float) $raw['confidence'] : 0.85,
            'data_limitations' => is_array($raw['data_limitations'] ?? null) ? $raw['data_limitations'] : [],
        ];
    }
}
