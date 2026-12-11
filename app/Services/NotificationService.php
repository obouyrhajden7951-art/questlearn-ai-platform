<?php

namespace App\Services;

use App\Models\Defi;
use App\Models\DecisionAdmin;
use App\Models\NotificationAdmin;
use App\Models\ProgressionEtudiant;
use App\Models\SalleJeu;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class NotificationService
{
    public function __construct(protected BadgeService $badgeService) {}

    /**
     * Vérifier si un blocage (3 échecs) a eu lieu et créer une notification admin unique si nécessaire.
     */
    public function verifierBlocageEtNotifier(Utilisateur $etudiant, int $idDefi): ?NotificationAdmin
    {
        $defi = Defi::find($idDefi);
        if (!$defi) {
            return null;
        }

        // Compter les tentatives échouées sur ce défi
        $nbEchecs = Tentative::where('idUtilisateur', $etudiant->idUtilisateur)
            ->where('idDefi', $idDefi)
            ->where('statutTentative', Tentative::STATUT_ECHOUEE)
            ->count();

        if ($nbEchecs >= 3) {
            // Vérifier si une notification non traitée existe déjà pour cet étudiant et ce défi (anti-doublon)
            $existeNotification = NotificationAdmin::where('idUtilisateurEtudiant', $etudiant->idUtilisateur)
                ->where('idDefi', $idDefi)
                ->whereIn('statutNotificationAdmin', [NotificationAdmin::STATUT_NON_LUE, NotificationAdmin::STATUT_LUE])
                ->first();

            if ($existeNotification) {
                return $existeNotification;
            }

            // Créer la notification administrative
            return NotificationAdmin::create([
                'idUtilisateurEtudiant' => $etudiant->idUtilisateur,
                'idDefi' => $idDefi,
                'idUtilisateurAdminDestinataire' => null, // Diffusée à l'équipe admin
                'message' => "L'étudiant #{$etudiant->idUtilisateur} ({$etudiant->prenomUtilisateur} {$etudiant->nomUtilisateur}) a échoué 3 fois au défi '{$defi->titreDefi}'. Son accès est suspendu en attente d'une décision administrative.",
                'dateCreationNotificationAdmin' => now(),
                'statutNotificationAdmin' => NotificationAdmin::STATUT_NON_LUE,
            ]);
        }

        return null;
    }

    /**
     * Liste des notifications administratives.
     */
    public function getNotifications(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = NotificationAdmin::with([
            'etudiant:idUtilisateur,nomUtilisateur,prenomUtilisateur,email',
            'defi:idDefi,titreDefi,idSalle',
            'defi.salle:idSalle,nomSalle',
            'decision',
        ]);

        if (!empty($filters['statutNotificationAdmin'])) {
            $query->where('statutNotificationAdmin', $filters['statutNotificationAdmin']);
        }

        return $query->orderBy('idNotification', 'desc')->paginate($perPage);
    }

    /**
     * Consulter une notification précise.
     */
    public function getNotification(int $idNotification): NotificationAdmin
    {
        $notif = NotificationAdmin::with([
            'etudiant',
            'defi.salle',
            'decision.admin',
        ])->find($idNotification);

        if (!$notif) {
            throw new NotFoundHttpException("Notification non trouvée.");
        }

        return $notif;
    }

    /**
     * Marquer une notification comme lue.
     */
    public function marquerCommeLue(int $idNotification): NotificationAdmin
    {
        $notif = NotificationAdmin::find($idNotification);
        if (!$notif) {
            throw new NotFoundHttpException("Notification non trouvée.");
        }

        if ($notif->statutNotificationAdmin === NotificationAdmin::STATUT_NON_LUE) {
            $notif->update([
                'statutNotificationAdmin' => NotificationAdmin::STATUT_LUE,
            ]);
        }

        return $notif;
    }

    /**
     * Prendre une décision administrative : NOUVELLE_TENTATIVE ou DEBLOCAGE.
     */
    public function prendreDecision(
        Utilisateur $admin,
        int $idNotification,
        string $typeDecision,
        string $justification
    ): DecisionAdmin {
        if ($admin->role !== 'ADMIN') {
            throw new UnprocessableEntityHttpException("Seul un administrateur peut enregistrer une décision.");
        }

        if (!in_array($typeDecision, [DecisionAdmin::TYPE_NOUVELLE_TENTATIVE, DecisionAdmin::TYPE_DEBLOCAGE], true)) {
            throw new UnprocessableEntityHttpException("Type de décision invalide (attendu: NOUVELLE_TENTATIVE ou DEBLOCAGE).");
        }

        $notification = NotificationAdmin::with('defi')->find($idNotification);
        if (!$notification) {
            throw new NotFoundHttpException("Notification introuvable.");
        }

        if ($notification->decision()->exists()) {
            throw new UnprocessableEntityHttpException("Une décision a déjà été prise pour cette notification.");
        }

        $idSalle = $notification->defi->idSalle;
        $idEtudiant = $notification->idUtilisateurEtudiant;

        $decision = DB::transaction(function () use ($admin, $notification, $idEtudiant, $idSalle, $typeDecision, $justification) {
            // 1. Enregistrer la décision
            $decision = DecisionAdmin::create([
                'idNotification' => $notification->idNotification,
                'idUtilisateurAdmin' => $admin->idUtilisateur,
                'idUtilisateurEtudiant' => $idEtudiant,
                'idSalle' => $idSalle,
                'typeDecision' => $typeDecision,
                'justification' => $justification,
                'dateDecision' => now(),
            ]);

            // 2. Marquer la notification comme traitée
            $notification->update([
                'statutNotificationAdmin' => NotificationAdmin::STATUT_TRAITEE,
                'idUtilisateurAdminDestinataire' => $admin->idUtilisateur,
            ]);

            // 3. Appliquer l'effet de la décision
            if ($typeDecision === DecisionAdmin::TYPE_DEBLOCAGE) {
                // Débloquer ou valider la salle pour l'étudiant
                $progression = ProgressionEtudiant::where('idUtilisateur', $idEtudiant)
                    ->where('idSalle', $idSalle)
                    ->first();

                if ($progression) {
                    $progression->update([
                        'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_TERMINEE,
                        'dateCompletion' => now(),
                        'sourceDeblocage' => ProgressionEtudiant::SOURCE_ADMINISTRATEUR,
                    ]);
                }
            } elseif ($typeDecision === DecisionAdmin::TYPE_NOUVELLE_TENTATIVE) {
                // Autoriser l'étudiant à relancer une tentative : remettre la progression à DEBLOQUEE
                $progression = ProgressionEtudiant::where('idUtilisateur', $idEtudiant)
                    ->where('idSalle', $idSalle)
                    ->first();

                if ($progression && $progression->statutProgressionEtudiant === ProgressionEtudiant::STATUT_EN_COURS) {
                    $progression->update([
                        'statutProgressionEtudiant' => ProgressionEtudiant::STATUT_DEBLOQUEE,
                    ]);
                }
            }

            return $decision->load(['notification', 'admin', 'etudiant', 'salle']);
        });

        if ($typeDecision === DecisionAdmin::TYPE_DEBLOCAGE && $decision->etudiant) {
            $this->badgeService->verifierEtAttribuerSansBloquer($decision->etudiant);
        }

        return $decision;
    }
}
