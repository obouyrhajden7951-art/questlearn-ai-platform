<?php

namespace App\Services\AI;

use App\Models\ConversationIA;
use App\Models\Defi;
use App\Models\MessageIA;
use App\Models\PersonnageIA;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use App\Services\EtudiantJeuService;
use App\Services\EtudiantDefiService;
use App\Services\EtudiantGroupeAccesService;
use App\Services\Rag\RagRetrievalService;
use App\Exceptions\DefiNotAccessibleException;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class CompanionService
{
    /**
     * Réponse de repli si le modèle tente de révéler une solution avant tout essai.
     */
    private const REPONSE_SANS_SOLUTION = "Je ne te donne pas la solution tout de suite : essaie d'abord une réponse par toi-même. Ensuite, demande-moi un indice ou une explication et je t'accompagne pas à pas.";

    public function __construct(
        protected AIServiceInterface $aiService,
        protected PedagogicalContextService $contextService,
        protected EtudiantJeuService $etudiantJeuService,
        protected EtudiantDefiService $etudiantDefiService,
        protected EtudiantGroupeAccesService $groupeAccesService,
        protected RagRetrievalService $ragRetrieval,
    ) {}

    /**
     * Démarrer une conversation avec le compagnon IA choisi par l'étudiant.
     */
    public function startConversation(Utilisateur $etudiant, ?int $idSalle = null): ConversationIA
    {
        $personnage = $this->etudiantJeuService->getMonPersonnage($etudiant);
        if (! $personnage) {
            throw new UnprocessableEntityHttpException(
                "Vous devez choisir votre personnage IA avant de démarrer une aventure avec votre compagnon (Route: POST /api/etudiant/choix-personnage)."
            );
        }

        if ($idSalle) {
            $salle = SalleJeu::find($idSalle);
            if (! $salle) {
                throw new NotFoundHttpException('Salle non trouvée.');
            }
            if (! in_array((int) $salle->idSalle, $this->etudiantDefiService->getSallesAutoriseesIds($etudiant), true)) {
                throw new DefiNotAccessibleException('Cette salle ne fait pas partie des salles accessibles de votre parcours actif.');
            }
        }

        // idChapitre reste NULL pour COMPAGNON_JEU (triggers MySQL) : la salle
        // porte le contexte de mission dans idSalle.
        return ConversationIA::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idChapitre' => null,
            'idSalle' => $idSalle,
            'idPersonnage' => $personnage->idPersonnage,
            'typeConversation' => ConversationIA::TYPE_COMPAGNON_JEU,
            'dateDebutConversationIA' => now(),
            'dateFinConversationIA' => null,
        ])->load('personnage');
    }

    /**
     * Envoyer un message au compagnon IA et recevoir son retour interactif.
     *
     * @return array{userMessage: MessageIA, aiMessage: MessageIA, personnage: PersonnageIA, sources: list<array<string, mixed>>}
     */
    public function sendMessage(
        Utilisateur $etudiant,
        int $idConversation,
        string $messageTexte,
        ?int $idDefi = null,
        int $niveauIndice = 0
    ): array {
        $conversation = ConversationIA::where('idConversation', $idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_COMPAGNON_JEU)
            ->with(['personnage', 'salle.chapitre'])
            ->first();

        if (! $conversation) {
            throw new NotFoundHttpException('Conversation avec le compagnon non trouvée.');
        }

        if ($conversation->isClosed()) {
            throw new UnprocessableEntityHttpException('Cette conversation est clôturée.');
        }

        $personnageActuel = $this->etudiantJeuService->getMonPersonnage($etudiant);
        if (! $personnageActuel || $personnageActuel->idPersonnage !== $conversation->idPersonnage) {
            throw new UnprocessableEntityHttpException('Ce compagnon ne correspond pas à votre personnage sélectionné.');
        }

        // Le défi ciblé doit appartenir à la salle de la conversation.
        $defi = null;
        if ($idDefi !== null) {
            $defi = Defi::where('idDefi', $idDefi)
                ->when($conversation->idSalle, fn ($q) => $q->where('idSalle', $conversation->idSalle))
                ->first();
            if (! $defi) {
                throw new UnprocessableEntityHttpException("Ce défi n'appartient pas à la salle de cette conversation.");
            }
        }

        // 1. Message étudiant persisté (courte transaction implicite).
        $userMsg = MessageIA::create([
            'idConversation' => $conversation->idConversation,
            'roleMessage' => MessageIA::ROLE_ETUDIANT,
            'contenuMessageIA' => $messageTexte,
            'dateEnvoi' => now(),
        ]);

        $systemPrompt = $this->contextService->buildCompanionContext(
            $etudiant,
            $personnageActuel,
            $conversation->idSalle ? (int) $conversation->idSalle : null
        );

        if ($niveauIndice > 0) {
            $niveauIndice = max(1, min(3, $niveauIndice));
            $systemPrompt .= "\nL'étudiant demande un INDICE de niveau {$niveauIndice}/3 : sois de plus en plus précis, sans jamais révéler la solution finale.\n";
        }

        // 2. Ancrage RAG sur le chapitre de la salle (best-effort, sources autorisées).
        $sources = [];
        $idChapitre = $conversation->salle?->idChapitre;
        if ($idChapitre) {
            // Périmètre strictement limité aux groupes actifs de CET étudiant.
            $groupIds = $this->groupeAccesService->getGroupesActifsCoherents($etudiant)
                ->pluck('idGroupe')
                ->map(static fn ($id): int => (int) $id)
                ->all();
            $rag = $this->ragRetrieval->retrieve((int) $idChapitre, $messageTexte, 4, $groupIds);
            if (($rag['sources'] ?? []) !== []) {
                $systemPrompt .= "\n--- EXTRAITS DU COURS (RAG LOCAL) ---\n"
                    .$this->ragRetrieval->formatForPrompt($rag['sources'])
                    ."\nBase tes explications sur ces extraits quand ils sont pertinents.\n";
                $sources = array_map(fn (array $source): array => [
                    'document_id' => $source['document_id'] ?? null,
                    'title' => $source['title'] ?? null,
                    'document_type' => $source['document_type'] ?? null,
                ], $rag['sources']);
            }
        }

        // 3. Historique : les 10 messages les PLUS RÉCENTS, rôles normalisés.
        $historique = MessageIA::where('idConversation', $conversation->idConversation)
            ->orderByDesc('idMessage')
            ->limit(10)
            ->get()
            ->reverse()
            ->map(fn (MessageIA $message): array => [
                'role' => $message->roleMessage === MessageIA::ROLE_ETUDIANT ? 'user' : 'assistant',
                'content' => $message->contenuMessageIA,
            ])
            ->values()
            ->all();

        // 4. Appel IA HORS transaction (pas de verrou DB pendant l'appel réseau).
        try {
            $reponseTexte = $this->aiService->generateResponse($systemPrompt, $historique);
        } catch (\Throwable $exception) {
            // Ne pas conserver un message étudiant sans réponse cohérente.
            $userMsg->delete();
            throw $exception;
        }

        // 5. Garde-fou : aucune solution révélée avant un premier essai.
        $reponseTexte = $this->filtrerSolutionAvantEssai($etudiant, $conversation, $defi, $reponseTexte);

        $aiMsg = MessageIA::create([
            'idConversation' => $conversation->idConversation,
            'roleMessage' => MessageIA::ROLE_IA,
            'contenuMessageIA' => $reponseTexte,
            'dateEnvoi' => now(),
        ]);

        return [
            'userMessage' => $userMsg,
            'aiMessage' => $aiMsg,
            'personnage' => $personnageActuel,
            'sources' => $sources,
        ];
    }

    /** Clôture une conversation avec le compagnon. */
    public function closeConversation(Utilisateur $etudiant, int $idConversation): ConversationIA
    {
        $conversation = ConversationIA::where('idConversation', $idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_COMPAGNON_JEU)
            ->first();

        if (! $conversation) {
            throw new NotFoundHttpException('Conversation avec le compagnon non trouvée.');
        }

        if (! $conversation->isClosed()) {
            $conversation->update(['dateFinConversationIA' => now()]);
        }

        return $conversation->fresh(['personnage', 'messages']);
    }

    /**
     * Empêche de révéler une réponse correcte tant que l'étudiant n'a pas tenté le défi.
     */
    private function filtrerSolutionAvantEssai(
        Utilisateur $etudiant,
        ConversationIA $conversation,
        ?Defi $defi,
        string $reponse
    ): string {
        $defis = $defi
            ? collect([$defi])
            : Defi::where('idSalle', $conversation->idSalle)->where('statutValidation', Defi::STATUT_VALIDE)->get();

        if ($defis->isEmpty()) {
            return $reponse;
        }

        $aDejaEssaye = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->whereIn('idDefi', $defis->pluck('idDefi'))
            ->exists();
        if ($aDejaEssaye) {
            return $reponse;
        }

        $solutions = [];
        foreach ($defis as $d) {
            foreach ($d->questions()->with('options')->get() as $question) {
                foreach ($question->options as $option) {
                    if ($option->estCorrecteOptionReponse) {
                        $solutions[] = (string) $option->texteOptionReponse;
                    }
                }
                $criteres = is_array($question->criteresCorrection) ? $question->criteresCorrection : [];
                foreach (['reponseExacte', 'reponseAttendue'] as $champ) {
                    if (isset($criteres[$champ]) && is_string($criteres[$champ])) {
                        $solutions[] = $criteres[$champ];
                    }
                }
            }

            $config = is_array($d->contenuConfiguration) ? $d->contenuConfiguration : [];
            if (isset($config['reponseAttendue']) && is_string($config['reponseAttendue'])) {
                $solutions[] = $config['reponseAttendue'];
            }
        }

        $reponseLower = mb_strtolower($reponse);
        foreach (array_unique($solutions) as $solution) {
            $solution = trim($solution);
            if (mb_strlen($solution) >= 3 && str_contains($reponseLower, mb_strtolower($solution))) {
                return self::REPONSE_SANS_SOLUTION;
            }
        }

        return $reponse;
    }

    /**
     * Liste paginée des conversations avec le compagnon.
     */
    public function getConversations(Utilisateur $etudiant, int $perPage = 15): LengthAwarePaginator
    {
        return ConversationIA::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_COMPAGNON_JEU)
            ->with(['personnage', 'chapitre', 'salle'])
            ->orderBy('idConversation', 'desc')
            ->paginate($perPage);
    }

    /**
     * Détails complets d'une conversation avec le compagnon.
     */
    public function getConversationDetails(Utilisateur $etudiant, int $idConversation): ConversationIA
    {
        $conv = ConversationIA::where('idConversation', $idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_COMPAGNON_JEU)
            ->with(['personnage', 'chapitre', 'salle', 'messages'])
            ->first();

        if (! $conv) {
            throw new NotFoundHttpException('Conversation avec le compagnon non trouvée.');
        }

        return $conv;
    }
}
