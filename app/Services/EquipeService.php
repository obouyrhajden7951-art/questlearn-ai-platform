<?php

namespace App\Services;

use App\Exceptions\DefiNotAccessibleException;
use App\Models\ContributionEquipe;
use App\Models\Defi;
use App\Models\EquipeDefi;
use App\Models\MembreEquipe;
use App\Models\QuestionDefi;
use App\Models\ReponseEtudiant;
use App\Models\ResultatEquipe;
use App\Models\Tentative;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Mode collaboratif facultatif : équipes par défi, contributions individuelles
 * conservées, résultat collectif agrégé à partir des meilleures réponses.
 */
class EquipeService
{
    public function creer(Utilisateur $etudiant, Defi $defi, string $nomEquipe, ?int $tailleMax = null): EquipeDefi
    {
        if (! $defi->estCollaboratif) {
            throw new UnprocessableEntityHttpException("Ce défi n'est pas configuré en mode collaboratif.");
        }
        $this->assertDefiAccessible($etudiant, $defi);

        if ($this->equipeActivePourDefi($etudiant, (int) $defi->idDefi)) {
            throw new UnprocessableEntityHttpException('Vous appartenez déjà à une équipe active pour ce défi.');
        }

        $taille = max(2, min(10, $tailleMax ?? $defi->tailleEquipeMax ?? 4));

        return DB::transaction(function () use ($etudiant, $defi, $nomEquipe, $taille): EquipeDefi {
            $equipe = EquipeDefi::create([
                'idDefi' => $defi->idDefi,
                'nomEquipe' => mb_substr(trim($nomEquipe) !== '' ? trim($nomEquipe) : 'Équipe '.$etudiant->prenomUtilisateur, 0, 120),
                'codeInvitation' => $this->genererCodeInvitation(),
                'idCreateur' => $etudiant->idUtilisateur,
                'statutEquipe' => EquipeDefi::STATUT_ACTIVE,
                'tailleMax' => $taille,
            ]);

            MembreEquipe::firstOrCreate(
                ['idEquipe' => $equipe->idEquipe, 'idUtilisateur' => $etudiant->idUtilisateur],
                ['roleMembre' => MembreEquipe::ROLE_CHEF, 'dateAdhesion' => now()]
            );

            ResultatEquipe::firstOrCreate(
                ['idEquipe' => $equipe->idEquipe],
                ['scoreEquipe' => 0, 'statutResultatEquipe' => ResultatEquipe::STATUT_EN_COURS, 'dateCalcul' => now()]
            );

            return $equipe->load(['membres.utilisateur', 'resultat', 'defi']);
        }, 3);
    }

    public function rejoindre(Utilisateur $etudiant, string $codeInvitation): EquipeDefi
    {
        $code = strtoupper(trim($codeInvitation));

        return DB::transaction(function () use ($etudiant, $code): EquipeDefi {
            $equipe = EquipeDefi::where('codeInvitation', $code)->lockForUpdate()->first();
            if (! $equipe) {
                throw new NotFoundHttpException('Équipe introuvable pour ce code d’invitation.');
            }
            if ($equipe->statutEquipe !== EquipeDefi::STATUT_ACTIVE) {
                throw new UnprocessableEntityHttpException("Cette équipe n'est plus active.");
            }

            $defi = Defi::findOrFail($equipe->idDefi);
            $this->assertDefiAccessible($etudiant, $defi);

            $dejaMembre = MembreEquipe::where('idEquipe', $equipe->idEquipe)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->exists();
            if ($dejaMembre) {
                return $equipe->load(['membres.utilisateur', 'resultat', 'defi']);
            }

            $autreEquipe = $this->equipeActivePourDefi($etudiant, (int) $defi->idDefi);
            if ($autreEquipe) {
                throw new UnprocessableEntityHttpException('Vous appartenez déjà à une autre équipe active pour ce défi.');
            }

            if ($equipe->membres()->count() >= (int) $equipe->tailleMax) {
                throw new UnprocessableEntityHttpException("Cette équipe est complète ({$equipe->tailleMax} membres maximum).");
            }

            MembreEquipe::create([
                'idEquipe' => $equipe->idEquipe,
                'idUtilisateur' => $etudiant->idUtilisateur,
                'roleMembre' => MembreEquipe::ROLE_MEMBRE,
                'dateAdhesion' => now(),
            ]);

            return $equipe->fresh(['membres.utilisateur', 'resultat', 'defi']);
        }, 3);
    }

    public function quitter(Utilisateur $etudiant, int $idEquipe): void
    {
        DB::transaction(function () use ($etudiant, $idEquipe): void {
            $membre = MembreEquipe::where('idEquipe', $idEquipe)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->lockForUpdate()
                ->first();
            if (! $membre) {
                throw new AccessDeniedHttpException("Vous n'êtes pas membre de cette équipe.");
            }

            $membre->delete();

            if ($membre->roleMembre === MembreEquipe::ROLE_CHEF) {
                $suivant = MembreEquipe::where('idEquipe', $idEquipe)->orderBy('idMembre')->first();
                $suivant?->update(['roleMembre' => MembreEquipe::ROLE_CHEF]);
            }
        }, 3);
    }

    /** @return Collection<int, EquipeDefi> */
    public function mesEquipes(Utilisateur $etudiant, ?int $idDefi = null): Collection
    {
        return EquipeDefi::whereHas('membres', fn ($q) => $q->where('idUtilisateur', $etudiant->idUtilisateur))
            ->when($idDefi !== null, fn ($q) => $q->where('idDefi', $idDefi))
            ->with(['defi', 'resultat', 'membres.utilisateur'])
            ->orderByDesc('idEquipe')
            ->get();
    }

    public function equipeActivePourDefi(Utilisateur $etudiant, int $idDefi): ?EquipeDefi
    {
        return EquipeDefi::where('idDefi', $idDefi)
            ->where('statutEquipe', EquipeDefi::STATUT_ACTIVE)
            ->whereHas('membres', fn ($q) => $q->where('idUtilisateur', $etudiant->idUtilisateur))
            ->first();
    }

    public function details(Utilisateur $etudiant, int $idEquipe): array
    {
        $equipe = EquipeDefi::with([
            'defi.salle',
            'resultat',
            'membres.utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur,email',
            'contributions.utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur',
            'contributions.question:idQuestion,enonceQuestionDefi,notionLiee',
        ])->find($idEquipe);

        if (! $equipe) {
            throw new NotFoundHttpException('Équipe introuvable.');
        }

        $estMembre = $equipe->membres->contains('idUtilisateur', $etudiant->idUtilisateur);
        if (! $estMembre && ! $etudiant->isAdmin()) {
            throw new AccessDeniedHttpException("Vous n'avez pas accès aux résultats de cette équipe.");
        }

        return [
            'equipe' => [
                'idEquipe' => $equipe->idEquipe,
                'idDefi' => $equipe->idDefi,
                'nomEquipe' => $equipe->nomEquipe,
                'codeInvitation' => $equipe->codeInvitation,
                'statutEquipe' => $equipe->statutEquipe,
                'tailleMax' => $equipe->tailleMax,
                'titreDefi' => $equipe->defi?->titreDefi,
            ],
            'resultat' => $equipe->resultat,
            'membres' => $equipe->membres->map(fn (MembreEquipe $m) => [
                'idUtilisateur' => $m->idUtilisateur,
                'nom' => trim(($m->utilisateur?->prenomUtilisateur ?? '').' '.($m->utilisateur?->nomUtilisateur ?? '')),
                'roleMembre' => $m->roleMembre,
                'dateAdhesion' => $m->dateAdhesion?->toIso8601String(),
                'pointsContribution' => (float) $equipe->contributions->where('idUtilisateur', $m->idUtilisateur)->sum('pointsObtenus'),
            ])->values()->all(),
            'contributions' => $equipe->contributions->map(fn (ContributionEquipe $c) => [
                'idContribution' => $c->idContribution,
                'idUtilisateur' => $c->idUtilisateur,
                'auteur' => trim(($c->utilisateur?->prenomUtilisateur ?? '').' '.($c->utilisateur?->nomUtilisateur ?? '')),
                'idQuestion' => $c->idQuestion,
                'enonceQuestion' => $c->question?->enonceQuestionDefi,
                'notionLiee' => $c->question?->notionLiee,
                'pointsObtenus' => (float) $c->pointsObtenus,
                'dateContribution' => $c->dateContribution?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    /** Enregistre la contribution individuelle liée à une tentative d'équipe. */
    public function enregistrerContribution(Utilisateur $etudiant, Tentative $tentative, ReponseEtudiant $reponse): ?ContributionEquipe
    {
        if (! $tentative->idEquipe) {
            return null;
        }

        $estMembre = MembreEquipe::where('idEquipe', $tentative->idEquipe)
            ->where('idUtilisateur', $etudiant->idUtilisateur)
            ->exists();
        if (! $estMembre) {
            return null;
        }

        return ContributionEquipe::create([
            'idEquipe' => $tentative->idEquipe,
            'idUtilisateur' => $etudiant->idUtilisateur,
            'idQuestion' => $reponse->idQuestion,
            'idTentative' => $reponse->idTentative,
            'contenuContribution' => $reponse->contenuReponseEtudiant,
            'pointsObtenus' => $reponse->pointsObtenus,
            'dateContribution' => now(),
        ]);
    }

    /** Agrège les meilleures contributions des membres et met à jour le résultat collectif. */
    public function recalculerResultat(int $idEquipe): ?ResultatEquipe
    {
        $equipe = EquipeDefi::with('defi')->find($idEquipe);
        if (! $equipe || ! $equipe->defi) {
            return null;
        }

        $questions = $equipe->defi->questions()->get();
        $idsTentatives = Tentative::where('idEquipe', $idEquipe)->pluck('idTentative');
        $reponses = ReponseEtudiant::whereIn('idTentative', $idsTentatives)
            ->get()
            ->groupBy('idQuestion');

        $details = [];
        $pointsObtenus = 0.0;
        $baremeTotal = 0.0;

        foreach ($questions as $question) {
            /** @var QuestionDefi $question */
            $bareme = (float) ($question->baremeQuestionDefi ?: 10);
            $baremeTotal += $bareme;

            $meilleure = $reponses->get($question->idQuestion, collect())
                ->sortByDesc('pointsObtenus')
                ->first();

            $points = (float) ($meilleure->pointsObtenus ?? 0);
            $pointsObtenus += $points;

            $details[] = [
                'idQuestion' => $question->idQuestion,
                'enonce' => $question->enonceQuestionDefi,
                'notionLiee' => $question->notionLiee,
                'pointsMeilleur' => $points,
                'idUtilisateurMeilleur' => $meilleure?->tentative?->idUtilisateur,
            ];
        }

        $score = $baremeTotal > 0 ? round(($pointsObtenus / $baremeTotal) * 10, 2) : 0.0;
        $statut = $score >= (float) $equipe->defi->scoreMinimum
            ? ResultatEquipe::STATUT_VALIDEE
            : ResultatEquipe::STATUT_EN_COURS;

        return ResultatEquipe::updateOrCreate(
            ['idEquipe' => $idEquipe],
            [
                'scoreEquipe' => $score,
                'statutResultatEquipe' => $statut,
                'detailsJson' => $details,
                'dateCalcul' => now(),
            ]
        );
    }

    private function assertDefiAccessible(Utilisateur $etudiant, Defi $defi): void
    {
        if ($defi->salle) {
            app(ParcoursPedagogiqueService::class)->assertSalleChapitreAccessible($etudiant, $defi->salle);
        }

        $salles = app(EtudiantDefiService::class)->getSallesAutoriseesIds($etudiant);
        if (! in_array((int) $defi->idSalle, $salles, true)) {
            throw new DefiNotAccessibleException("Ce défi n'appartient pas au parcours de votre groupe actif.");
        }

        app(CleService::class)->assertDefiAccessible($etudiant, $defi);
    }

    private function genererCodeInvitation(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (EquipeDefi::where('codeInvitation', $code)->exists());

        return $code;
    }
}
