<?php

namespace App\Services\AI;

use App\Models\ConversationIA;
use App\Models\MessageIA;
use App\Models\PersonnageIA;
use App\Models\SalleJeu;
use App\Models\Utilisateur;
use App\Services\EtudiantJeuService;
use App\Services\EtudiantDefiService;
use App\Exceptions\DefiNotAccessibleException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class CompanionService
{
    public function __construct(
        protected AIServiceInterface $aiService,
        protected PedagogicalContextService $contextService,
        protected EtudiantJeuService $etudiantJeuService,
        protected EtudiantDefiService $etudiantDefiService,
    ) {}

    /**
     * Démarrer ou reprendre la conversation avec le compagnon IA choisi par l'étudiant.
     */
    public function startConversation(Utilisateur $etudiant, ?int $idSalle = null): ConversationIA
    {
        // 1. Récupérer le personnage IA choisi par cet étudiant (Phase 4)
        $personnage = $this->etudiantJeuService->getMonPersonnage($etudiant);
        if (!$personnage) {
            throw new UnprocessableEntityHttpException(
                "Vous devez choisir votre personnage IA avant de démarrer une aventure avec votre compagnon (Route: POST /api/etudiant/choix-personnage)."
            );
        }

        // Si une salle est spécifiée, récupérer son chapitre
        $idChapitre = null;
        if ($idSalle) {
            $salle = SalleJeu::find($idSalle);
            if (! $salle) {
                throw new NotFoundHttpException('Salle non trouvée.');
            }
            if (! in_array((int) $salle->idSalle, $this->etudiantDefiService->getSallesAutoriseesIds($etudiant), true)) {
                throw new DefiNotAccessibleException('Cette salle ne fait pas partie des salles accessibles de votre parcours actif.');
            }
            $idChapitre = $salle->idChapitre;
        }

        return ConversationIA::create([
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idChapitre' => $idChapitre,
            'idPersonnage' => $personnage->idPersonnage,
            'typeConversation' => ConversationIA::TYPE_COMPAGNON_JEU,
            'dateDebutConversationIA' => now(),
            'dateFinConversationIA' => null,
        ])->load('personnage');
    }

    /**
     * Envoyer un message au compagnon IA et recevoir son retour interactif.
     */
    public function sendMessage(Utilisateur $etudiant, int $idConversation, string $messageTexte): array
    {
        $conversation = ConversationIA::where('idConversation', $idConversation)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_COMPAGNON_JEU)
            ->with('personnage')
            ->first();

        if (!$conversation) {
            throw new NotFoundHttpException("Conversation avec le compagnon non trouvée.");
        }

        if ($conversation->isClosed()) {
            throw new UnprocessableEntityHttpException("Cette conversation est clôturée.");
        }

        // Vérifier que le personnage de la conversation correspond bien au choix actuel de l'étudiant
        $personnageActuel = $this->etudiantJeuService->getMonPersonnage($etudiant);
        if (!$personnageActuel || $personnageActuel->idPersonnage !== $conversation->idPersonnage) {
            throw new UnprocessableEntityHttpException("Ce compagnon ne correspond pas à votre personnage sélectionné.");
        }

        return DB::transaction(function () use ($conversation, $etudiant, $personnageActuel, $messageTexte) {
            // 1. Enregistrer le message de l'étudiant
            $userMsg = MessageIA::create([
                'idConversation' => $conversation->idConversation,
                'roleMessage' => MessageIA::ROLE_ETUDIANT,
                'contenuMessageIA' => $messageTexte,
                'dateEnvoi' => now(),
            ]);

            // 2. Construire le prompt système avec personnalité et contexte
            $systemPrompt = $this->contextService->buildCompanionContext($etudiant, $personnageActuel);

            $historique = $conversation->messages()
                ->orderBy('idMessage', 'asc')
                ->limit(10)
                ->get()
                ->map(fn($m) => [
                    'role' => $m->roleMessage,
                    'content' => $m->contenuMessageIA,
                ])
                ->toArray();

            // 3. Appel du modèle IA
            $reponseTexte = $this->aiService->generateResponse($systemPrompt, $historique);

            // 4. Enregistrer la réponse de l'IA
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
            ];
        });
    }

    /**
     * Liste paginée des conversations avec le compagnon.
     */
    public function getConversations(Utilisateur $etudiant, int $perPage = 15): LengthAwarePaginator
    {
        return ConversationIA::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('typeConversation', ConversationIA::TYPE_COMPAGNON_JEU)
            ->with(['personnage', 'chapitre'])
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
            ->with(['personnage', 'chapitre', 'messages'])
            ->first();

        if (!$conv) {
            throw new NotFoundHttpException("Conversation avec le compagnon non trouvée.");
        }

        return $conv;
    }
}
