<?php

namespace App\Services;

use App\Exceptions\CourseNotAccessibleException;
use App\Models\CodeAccesCours;
use App\Models\Cours;
use App\Models\Groupe;
use App\Models\UtilisationCodeAcces;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class AccessCodeService
{
    public function __construct(
        private readonly EtudiantGroupeAccesService $groupeAccesService
    ) {
    }

    public function hashCode(string $plainCode): string
    {
        $normalized = strtoupper(trim($plainCode));
        $secret = (string) config('app.key', 'questlearn-default-key');

        return hash_hmac('sha256', $normalized, $secret);
    }

    public function generatePlainCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $part = function (int $length) use ($alphabet): string {
            $out = '';
            $max = strlen($alphabet) - 1;
            for ($i = 0; $i < $length; $i++) {
                $out .= $alphabet[random_int(0, $max)];
            }

            return $out;
        };

        return 'QL-'.$part(4).'-'.$part(4);
    }

    private function maskCode(string $plainCode): string
    {
        $clean = strtoupper(trim($plainCode));
        $tail = strlen($clean) >= 4 ? substr($clean, -4) : '****';

        return 'QL-****-'.$tail;
    }

    /**
     * Génère et persiste un code d'accès haché (le code en clair n'est retourné qu'une seule fois).
     *
     * @return array{codeAcces: CodeAccesCours, plainCode: string}
     */
    public function genererCode(int $idCours, Utilisateur $admin, array $options = []): array
    {
        return DB::transaction(function () use ($idCours, $admin, $options): array {
            $cours = Cours::findOrFail($idCours);

            if (! empty($options['idGroupe'])) {
                Groupe::findOrFail((int) $options['idGroupe']);
            }

            $plainCode = isset($options['codePersonnalise']) && trim((string) $options['codePersonnalise']) !== ''
                ? strtoupper(trim((string) $options['codePersonnalise']))
                : $this->generatePlainCode();

            $codeAcces = CodeAccesCours::create([
                'idCours' => $cours->idCours,
                'idGroupe' => isset($options['idGroupe']) && $options['idGroupe'] !== '' ? (int) $options['idGroupe'] : null,
                'codeHash' => $this->hashCode($plainCode),
                'prefixeCode' => $this->maskCode($plainCode),
                'libelle' => isset($options['libelle']) ? trim((string) $options['libelle']) ?: null : null,
                'estActif' => true,
                'dateExpiration' => ! empty($options['dateExpiration']) ? Carbon::parse($options['dateExpiration']) : null,
                'maxUtilisations' => isset($options['maxUtilisations']) && $options['maxUtilisations'] !== '' ? (int) $options['maxUtilisations'] : null,
                'nbUtilisations' => 0,
                'creePar' => $admin->idUtilisateur,
                'dateCreation' => now(),
                'dateModification' => now(),
            ]);

            if (($options['activerProtectionCours'] ?? true) === true && ! $cours->accesParCodeRequis) {
                $cours->update(['accesParCodeRequis' => true]);
            }

            return [
                'codeAcces' => $codeAcces->load(['cours:idCours,titreCours', 'groupe:idGroupe,nomGroupe']),
                'plainCode' => $plainCode,
            ];
        });
    }

    /**
     * Renouvelle le secret d'un code existant (l'ancien secret devient immédiatement invalide).
     *
     * @return array{codeAcces: CodeAccesCours, plainCode: string}
     */
    public function renouvelerCode(int $idCodeAcces, array $options = []): array
    {
        $codeAcces = CodeAccesCours::findOrFail($idCodeAcces);
        $plainCode = $this->generatePlainCode();

        $codeAcces->update([
            'codeHash' => $this->hashCode($plainCode),
            'prefixeCode' => $this->maskCode($plainCode),
            'estActif' => true,
            'dateExpiration' => array_key_exists('dateExpiration', $options)
                ? ($options['dateExpiration'] ? Carbon::parse($options['dateExpiration']) : null)
                : $codeAcces->dateExpiration,
            'maxUtilisations' => array_key_exists('maxUtilisations', $options)
                ? ($options['maxUtilisations'] !== null ? (int) $options['maxUtilisations'] : null)
                : $codeAcces->maxUtilisations,
            'dateModification' => now(),
        ]);

        return [
            'codeAcces' => $codeAcces->fresh(['cours:idCours,titreCours', 'groupe:idGroupe,nomGroupe']),
            'plainCode' => $plainCode,
        ];
    }

    public function modifierCode(int $idCodeAcces, array $data): CodeAccesCours
    {
        $codeAcces = CodeAccesCours::findOrFail($idCodeAcces);

        $codeAcces->update([
            'libelle' => array_key_exists('libelle', $data) ? $data['libelle'] : $codeAcces->libelle,
            'estActif' => array_key_exists('estActif', $data) ? (bool) $data['estActif'] : $codeAcces->estActif,
            'dateExpiration' => array_key_exists('dateExpiration', $data)
                ? ($data['dateExpiration'] ? Carbon::parse($data['dateExpiration']) : null)
                : $codeAcces->dateExpiration,
            'maxUtilisations' => array_key_exists('maxUtilisations', $data)
                ? ($data['maxUtilisations'] !== null && $data['maxUtilisations'] !== '' ? (int) $data['maxUtilisations'] : null)
                : $codeAcces->maxUtilisations,
            'dateModification' => now(),
        ]);

        return $codeAcces->fresh(['cours:idCours,titreCours', 'groupe:idGroupe,nomGroupe']);
    }

    public function desactiverCode(int $idCodeAcces): CodeAccesCours
    {
        $codeAcces = CodeAccesCours::findOrFail($idCodeAcces);
        $codeAcces->update([
            'estActif' => false,
            'dateModification' => now(),
        ]);

        return $codeAcces->fresh(['cours:idCours,titreCours', 'groupe:idGroupe,nomGroupe']);
    }

    public function listerCodes(?int $idCours = null, ?int $idGroupe = null): Collection
    {
        $query = CodeAccesCours::with(['cours:idCours,titreCours', 'groupe:idGroupe,nomGroupe'])
            ->withCount('utilisations')
            ->orderByDesc('idCodeAcces');

        if ($idCours !== null) {
            $query->where('idCours', $idCours);
        }
        if ($idGroupe !== null) {
            $query->where('idGroupe', $idGroupe);
        }

        return $query->get();
    }

    public function getUtilisations(int $idCodeAcces): Collection
    {
        CodeAccesCours::findOrFail($idCodeAcces);

        return UtilisationCodeAcces::where('idCodeAcces', $idCodeAcces)
            ->with(['utilisateur:idUtilisateur,nomUtilisateur,prenomUtilisateur,email', 'groupe:idGroupe,nomGroupe'])
            ->orderByDesc('idUtilisationCode')
            ->get();
    }

    /**
     * Détermine si le cours exige un code d'accès pour cet étudiant (via ses groupes actifs).
     *
     * @param  list<int>  $studentGroupIds
     */
    public function coursExigeCode(Cours $cours, array $studentGroupIds = []): bool
    {
        if ((bool) $cours->accesParCodeRequis) {
            return true;
        }

        return CodeAccesCours::where('idCours', $cours->idCours)
            ->where('estActif', true)
            ->where(function ($q) use ($studentGroupIds): void {
                $q->whereNull('idGroupe');
                if ($studentGroupIds !== []) {
                    $q->orWhereIn('idGroupe', $studentGroupIds);
                }
            })
            ->exists();
    }

    public function etudiantAValideCode(int $idCours, int $idUtilisateur): bool
    {
        return UtilisationCodeAcces::where('idCours', $idCours)
            ->where('idUtilisateur', $idUtilisateur)
            ->exists();
    }

    /**
     * Vérifie et consomme un code d'accès pour un étudiant sur un cours.
     * Applique les 5 conditions obligatoires et le rate-limiting strict.
     */
    public function validerCodeEtudiant(
        Utilisateur $etudiant,
        int $idCours,
        string $plainCode,
        ?string $ipAdresse = null
    ): UtilisationCodeAcces {
        // Conditions 1 & 2 : compte validé et non suspendu
        if (! $etudiant->isEtudiant() || ! $etudiant->isActive()) {
            throw new CourseNotAccessibleException('Votre compte doit être validé et actif pour utiliser un code d’accès.');
        }

        // Rate-limiting strict par étudiant & cours (max 5 tentatives / 5 minutes)
        $rateKey = "access-code-attempt:{$etudiant->idUtilisateur}:{$idCours}";
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            throw new TooManyRequestsHttpException(
                $seconds,
                "Trop de tentatives de code d'accès. Veuillez patienter {$seconds} seconde(s) avant de réessayer."
            );
        }

        $cours = Cours::findOrFail($idCours);

        // Condition 5 : cours publié
        if (! $cours->isPublie()) {
            throw new CourseNotAccessibleException('Ce cours n’est pas publié.');
        }

        // Condition 3 : appartenance à un groupe actif autorisé pour ce cours
        $groupesActifs = $this->groupeAccesService->getGroupesActifsCoherents($etudiant);
        $groupesPourCours = $groupesActifs->filter(function (Groupe $g) use ($idCours): bool {
            if ((int) $g->idCours === $idCours) {
                return true;
            }

            return $g->coursAssocies->contains('idCours', $idCours);
        });

        if ($groupesPourCours->isEmpty()) {
            throw new CourseNotAccessibleException(
                "Le code d'accès ne remplace pas l'affectation à un groupe autorisé pour ce cours."
            );
        }

        $studentGroupIds = $groupesPourCours->pluck('idGroupe')->map(fn ($id) => (int) $id)->all();
        $candidateHash = $this->hashCode($plainCode);

        return DB::transaction(function () use ($etudiant, $cours, $studentGroupIds, $candidateHash, $rateKey, $ipAdresse): UtilisationCodeAcces {
            $codes = CodeAccesCours::where('idCours', $cours->idCours)
                ->where(function ($q) use ($studentGroupIds): void {
                    $q->whereNull('idGroupe')->orWhereIn('idGroupe', $studentGroupIds);
                })
                ->lockForUpdate()
                ->get();

            /** @var CodeAccesCours|null $matched */
            $matched = null;
            foreach ($codes as $candidate) {
                if (hash_equals((string) $candidate->codeHash, $candidateHash)) {
                    $matched = $candidate;
                    break;
                }
            }

            if (! $matched) {
                RateLimiter::hit($rateKey, 300);

                throw new UnprocessableEntityHttpException("Code d'accès invalide pour ce cours.");
            }

            if (! $matched->estActif) {
                RateLimiter::hit($rateKey, 300);

                throw new UnprocessableEntityHttpException("Ce code d'accès a été désactivé par l'administration.");
            }

            if ($matched->isExpired()) {
                RateLimiter::hit($rateKey, 300);

                throw new UnprocessableEntityHttpException("Ce code d'accès est expiré.");
            }

            $existingUsage = UtilisationCodeAcces::where('idCodeAcces', $matched->idCodeAcces)
                ->where('idUtilisateur', $etudiant->idUtilisateur)
                ->first();
            if ($existingUsage) {
                RateLimiter::clear($rateKey);

                return $existingUsage;
            }

            if ($matched->isQuotaReached()) {
                RateLimiter::hit($rateKey, 300);

                throw new UnprocessableEntityHttpException("Ce code d'accès a atteint son nombre maximal d'utilisations.");
            }

            $matched->increment('nbUtilisations');
            RateLimiter::clear($rateKey);

            return UtilisationCodeAcces::create([
                'idCodeAcces' => $matched->idCodeAcces,
                'idUtilisateur' => $etudiant->idUtilisateur,
                'idCours' => $cours->idCours,
                'idGroupe' => $matched->idGroupe ?? ($studentGroupIds[0] ?? null),
                'dateUtilisation' => now(),
                'ipAdresse' => $ipAdresse,
            ]);
        });
    }
}
