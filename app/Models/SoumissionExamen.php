<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoumissionExamen extends Model
{
    protected $table = 'soumission_examen';
    protected $primaryKey = 'idSoumission';
    public $timestamps = false;

    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_SOUMIS = 'SOUMIS';
    public const STATUT_EN_CORRECTION = 'EN_CORRECTION';
    public const STATUT_CORRIGE = 'CORRIGE';
    public const STATUT_VALIDE = 'VALIDE';
    public const STATUT_PUBLIE = 'PUBLIE';

    protected $fillable = [
        'idExamen',
        'idEtudiant',
        'dateDebut',
        'dateSoumission',
        'statutSoumission',
        'scoreTotal',
        'scoreProposeIA',
        'commentaireEnseignant',
        'idEnseignantValidateur',
        'dateValidation',
        'datePublication',
    ];

    protected $casts = [
        'idSoumission'           => 'integer',
        'idExamen'               => 'integer',
        'idEtudiant'             => 'integer',
        'idEnseignantValidateur' => 'integer',
        'scoreTotal'             => 'float',
        'scoreProposeIA'         => 'float',
        'dateDebut'              => 'datetime',
        'dateSoumission'         => 'datetime',
        'dateValidation'         => 'datetime',
        'datePublication'        => 'datetime',
    ];

    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'idExamen', 'idExamen');
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idEtudiant', 'idUtilisateur');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idEnseignantValidateur', 'idUtilisateur');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseExamen::class, 'idSoumission', 'idSoumission');
    }

    public function estPublie(): bool
    {
        return $this->statutSoumission === self::STATUT_PUBLIE && $this->datePublication !== null;
    }

    public function estValide(): bool
    {
        return in_array($this->statutSoumission, [self::STATUT_VALIDE, self::STATUT_PUBLIE], true);
    }
}
