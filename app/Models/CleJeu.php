<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CleJeu extends Model
{
    public const CONDITION_MANUELLE = 'MANUELLE';
    public const CONDITION_SALLE_VALIDEE = 'SALLE_VALIDEE';
    public const CONDITION_DEFI_REUSSI = 'DEFI_REUSSI';
    public const CONDITION_CHAPITRE_TERMINE = 'CHAPITRE_TERMINE';
    public const CONDITION_SCORE_MIN = 'SCORE_MIN';

    public const CONDITIONS = [
        self::CONDITION_MANUELLE,
        self::CONDITION_SALLE_VALIDEE,
        self::CONDITION_DEFI_REUSSI,
        self::CONDITION_CHAPITRE_TERMINE,
        self::CONDITION_SCORE_MIN,
    ];

    protected $table = 'cle_jeu';
    protected $primaryKey = 'idCle';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'codeCle',
        'nomCle',
        'descriptionCle',
        'iconeCle',
        'conditionType',
        'conditionIdSalle',
        'conditionIdDefi',
        'conditionIdChapitre',
        'conditionScoreMin',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'conditionIdSalle' => 'integer',
            'conditionIdDefi' => 'integer',
            'conditionIdChapitre' => 'integer',
            'conditionScoreMin' => 'float',
            'actif' => 'boolean',
            'dateCreationCle' => 'datetime',
        ];
    }

    public function obtentions(): HasMany
    {
        return $this->hasMany(ObtentionCle::class, 'idCle', 'idCle');
    }

    public function consommations(): HasMany
    {
        return $this->hasMany(ConsommationCle::class, 'idCle', 'idCle');
    }

    public function isAutomatique(): bool
    {
        return $this->conditionType !== self::CONDITION_MANUELLE;
    }
}
