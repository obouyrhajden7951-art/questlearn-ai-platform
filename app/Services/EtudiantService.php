<?php

namespace App\Services;

use App\Models\DecisionCompte;
use App\Models\NotificationUtilisateur;
use App\Models\Utilisateur;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class EtudiantService
{
    /**
     * Create a new student by an administrator (validated by default).
     */
    public function createEtudiant(array $data): Utilisateur
    {
        return Utilisateur::create([
            'nomUtilisateur' => $data['nomUtilisateur'],
            'prenomUtilisateur' => $data['prenomUtilisateur'],
            'email' => mb_strtolower(trim((string) $data['email'])),
            'telephone' => $data['telephone'] ?? null,
            'niveauEtude' => $data['niveauEtude'] ?? null,
            'etablissement' => $data['etablissement'] ?? null,
            'motDePasse' => $data['motDePasse'],
            'role' => Utilisateur::ROLE_ETUDIANT,
            'statutUtilisateur' => 1,
            'statutCompte' => Utilisateur::STATUT_VALIDE,
        ]);
    }

    /**
     * Retrieve paginated list of students with optional search, statut, statutCompte and group filter.
     */
    public function getEtudiants(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Utilisateur::query()
            ->where('role', Utilisateur::ROLE_ETUDIANT)
            ->with(['appartenanceActive.groupe']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search): void {
                $q->where('nomUtilisateur', 'like', "%{$search}%")
                    ->orWhere('prenomUtilisateur', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['statutCompte']) && in_array($filters['statutCompte'], Utilisateur::STATUTS_COMPTE, true)) {
            $query->where('statutCompte', $filters['statutCompte']);
        } elseif (isset($filters['statut']) && $filters['statut'] !== '') {
            $statut = filter_var($filters['statut'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($statut !== null) {
                $query->where('statutUtilisateur', $statut ? 1 : 0);
            }
        }

        if (! empty($filters['idGroupe'])) {
            $idGroupe = (int) $filters['idGroupe'];
            $query->whereHas('appartenances', fn ($q) => $q
                ->where('idGroupe', $idGroupe)
                ->where('statutAppartenanceGroupe', 'ACTIF'));
        }

        return $query->orderBy('idUtilisateur', 'desc')->paginate($perPage);
    }

    /**
     * List registration requests / account validation queue.
     */
    public function getInscriptions(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $statutCompte = $filters['statutCompte'] ?? Utilisateur::STATUT_EN_ATTENTE;
        if ($statutCompte === 'ALL') {
            unset($filters['statutCompte']);
        } else {
            $filters['statutCompte'] = $statutCompte;
        }

        return $this->getEtudiants($filters, $perPage);
    }

    /**
     * Retrieve a student with current group, full membership history, and account decision history.
     */
    public function getEtudiantDetails(int $idUtilisateur): Utilisateur
    {
        return Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)
            ->with([
                'appartenanceActive.groupe.cours',
                'appartenanceActive.groupe.parcours',
                'appartenances.groupe',
                'decisionsCompte.admin',
            ])
            ->findOrFail($idUtilisateur);
    }

    /**
     * Update a student's basic information.
     */
    public function updateEtudiant(int $idUtilisateur, array $data): Utilisateur
    {
        $etudiant = Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)->findOrFail($idUtilisateur);

        $etudiant->update([
            'nomUtilisateur' => $data['nomUtilisateur'] ?? $etudiant->nomUtilisateur,
            'prenomUtilisateur' => $data['prenomUtilisateur'] ?? $etudiant->prenomUtilisateur,
            'email' => isset($data['email']) ? mb_strtolower(trim((string) $data['email'])) : $etudiant->email,
            'telephone' => array_key_exists('telephone', $data) ? $data['telephone'] : $etudiant->telephone,
            'niveauEtude' => array_key_exists('niveauEtude', $data) ? $data['niveauEtude'] : $etudiant->niveauEtude,
            'etablissement' => array_key_exists('etablissement', $data) ? $data['etablissement'] : $etudiant->etablissement,
        ]);

        return $etudiant->fresh(['appartenanceActive.groupe']);
    }

    /**
     * Legacy activate/deactivate endpoint, synced with statutCompte and decision history.
     */
    public function updateStatut(int $idUtilisateur, bool|int $statut, ?Utilisateur $admin = null): Utilisateur
    {
        $nouveauStatut = $statut ? Utilisateur::STATUT_VALIDE : Utilisateur::STATUT_SUSPENDU;

        return $this->changerStatutCompte($idUtilisateur, $admin, $nouveauStatut, $statut ? 'Activation administrative' : 'Désactivation administrative');
    }

    /**
     * Transition a student account status (EN_ATTENTE, VALIDE, REFUSE, SUSPENDU),
     * log DecisionCompte, revoke tokens on block, and send student notification.
     */
    public function changerStatutCompte(
        int $idUtilisateur,
        ?Utilisateur $admin,
        string $nouveauStatut,
        ?string $motif = null
    ): Utilisateur {
        if (! in_array($nouveauStatut, Utilisateur::STATUTS_COMPTE, true)) {
            throw new UnprocessableEntityHttpException('Statut de compte invalide.');
        }

        return DB::transaction(function () use ($idUtilisateur, $admin, $nouveauStatut, $motif): Utilisateur {
            $etudiant = Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)
                ->lockForUpdate()
                ->findOrFail($idUtilisateur);

            $ancienStatut = $etudiant->statutCompte ?: ($etudiant->statutUtilisateur ? Utilisateur::STATUT_VALIDE : Utilisateur::STATUT_SUSPENDU);
            $actif = $nouveauStatut === Utilisateur::STATUT_VALIDE;

            $etudiant->update([
                'statutCompte' => $nouveauStatut,
                'statutUtilisateur' => $actif ? 1 : 0,
                'motifDecision' => $motif !== null && trim($motif) !== '' ? trim($motif) : null,
                'dateDecisionStatut' => now(),
                'idAdminDecision' => $admin?->idUtilisateur,
            ]);

            if (! $actif) {
                $etudiant->tokens()->delete();
            }

            if ($admin) {
                DecisionCompte::create([
                    'idUtilisateur' => $etudiant->idUtilisateur,
                    'idAdmin' => $admin->idUtilisateur,
                    'ancienStatut' => $ancienStatut,
                    'nouveauStatut' => $nouveauStatut,
                    'motif' => $motif !== null && trim($motif) !== '' ? trim($motif) : null,
                    'dateDecision' => now(),
                ]);
            }

            [$notifType, $notifTitle, $notifMessage] = $this->buildNotificationPayload($ancienStatut, $nouveauStatut, $motif);
            NotificationUtilisateur::create([
                'idUtilisateurDestinataire' => $etudiant->idUtilisateur,
                'typeNotification' => $notifType,
                'titre' => $notifTitle,
                'message' => $notifMessage,
                'donneesJson' => [
                    'ancienStatut' => $ancienStatut,
                    'nouveauStatut' => $nouveauStatut,
                    'motif' => $motif,
                ],
                'estLue' => false,
                'dateCreation' => now(),
            ]);

            return $etudiant->fresh(['appartenanceActive.groupe', 'decisionsCompte.admin']);
        });
    }

    public function getDecisionsCompte(int $idUtilisateur): Collection
    {
        Utilisateur::where('role', Utilisateur::ROLE_ETUDIANT)->findOrFail($idUtilisateur);

        return DecisionCompte::where('idUtilisateur', $idUtilisateur)
            ->with('admin:idUtilisateur,nomUtilisateur,prenomUtilisateur,email')
            ->orderByDesc('idDecisionCompte')
            ->get();
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function buildNotificationPayload(string $ancienStatut, string $nouveauStatut, ?string $motif): array
    {
        $suffix = ($motif !== null && trim($motif) !== '') ? ' Motif : '.trim($motif) : '';

        return match ($nouveauStatut) {
            Utilisateur::STATUT_VALIDE => $ancienStatut === Utilisateur::STATUT_SUSPENDU
                ? [
                    NotificationUtilisateur::TYPE_COMPTE_REACTIVE,
                    'Compte réactivé',
                    'Votre compte étudiant a été réactivé par un administrateur.'.$suffix,
                ]
                : [
                    NotificationUtilisateur::TYPE_COMPTE_VALIDE,
                    'Compte validé',
                    'Votre inscription a été validée ! Vous pouvez désormais accéder au catalogue et à vos cours.'.$suffix,
                ],
            Utilisateur::STATUT_REFUSE => [
                NotificationUtilisateur::TYPE_COMPTE_REFUSE,
                'Demande d\'inscription refusée',
                'Votre demande d\'inscription a été refusée par l\'administration.'.$suffix,
            ],
            Utilisateur::STATUT_SUSPENDU => [
                NotificationUtilisateur::TYPE_COMPTE_SUSPENDU,
                'Compte suspendu',
                'Votre compte étudiant a été suspendu par un administrateur.'.$suffix,
            ],
            default => [
                NotificationUtilisateur::TYPE_INFO,
                'Mise à jour de votre compte',
                "Le statut de votre compte est passé à {$nouveauStatut}.{$suffix}",
            ],
        };
    }
}
