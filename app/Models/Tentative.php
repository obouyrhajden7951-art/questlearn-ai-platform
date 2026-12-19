<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tentative extends Model
{
    use HasFactory;

    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_REUSSIE = 'REUSSIE';
    public const STATUT_ECHOUEE = 'ECHOUEE';

    public const STATUTS = [
        self::STATUT_EN_COURS,
        self::STATUT_REUSSIE,
        self::STATUT_ECHOUEE,
    ];

    protected $table = 'tentative';
    protected $primaryKey = 'idTentative';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idDefi',
        'dateDebutTentative',
        'dateFinTentative',
        'pointsTotal',
        'nbEssais',
        'scoreTentative',
        'statutTentative',
        'idEquipe',
    ];

    protected function casts(): array
    {
        return [
            'dateDebutTentative' => 'datetime',
            'dateFinTentative' => 'datetime',
            'pointsTotal' => 'float',
            'scoreTentative' => 'float',
            'nbEssais' => 'integer',
        ];
    }

    public function isEnCours(): bool
    {
        return $this->statutTentative === self::STATUT_EN_COURS;
    }

    public function isTerminee(): bool
    {
        return in_array($this->statutTentative, [self::STATUT_REUSSIE, self::STATUT_ECHOUEE], true);
    }

    public function isReussie(): bool
    {
        return $this->statutTentative === self::STATUT_REUSSIE;
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function defi(): BelongsTo
    {
        return $this->belongsTo(Defi::class, 'idDefi', 'idDefi');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseEtudiant::class, 'idTentative', 'idTentative');
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(EquipeDefi::class, 'idEquipe', 'idEquipe');
    }

    /** Note sur 5 étoiles à partir du score sur 10. */
    public static function etoilesPourScore(float $scoreSur10): int
    {
        return (int) max(0, min(5, floor($scoreSur10 / 2)));
    }
}
