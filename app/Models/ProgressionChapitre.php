<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressionChapitre extends Model
{
    use HasFactory;

    public const STATUT_VERROUILLEE = 'VERROUILLEE';
    public const STATUT_DEBLOQUEE = 'DEBLOQUEE';
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_TERMINEE = 'TERMINEE';

    public const STATUTS = [
        self::STATUT_VERROUILLEE,
        self::STATUT_DEBLOQUEE,
        self::STATUT_EN_COURS,
        self::STATUT_TERMINEE,
    ];

    protected $table = 'progression_chapitre';
    protected $primaryKey = 'idProgressionChapitre';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idChapitre',
        'statutProgressionChapitre',
        'pourcentageProgression',
        'leconsTerminees',
        'evaluationValidee',
        'meilleurScoreEvaluation',
        'escapeGameDebloque',
        'escapeGameTermine',
        'resultatChapitre',
        'dateDeblocage',
        'dateValidation',
        'sourceDeblocage',
    ];

    protected function casts(): array
    {
        return [
            'pourcentageProgression' => 'integer',
            'leconsTerminees' => 'integer',
            'evaluationValidee' => 'boolean',
            'meilleurScoreEvaluation' => 'float',
            'escapeGameDebloque' => 'boolean',
            'escapeGameTermine' => 'boolean',
            'dateDeblocage' => 'datetime',
            'dateValidation' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }

    public function isDebloquee(): bool
    {
        return in_array($this->statutProgressionChapitre, [
            self::STATUT_DEBLOQUEE,
            self::STATUT_EN_COURS,
            self::STATUT_TERMINEE,
        ], true);
    }
}
