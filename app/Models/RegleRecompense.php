<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegleRecompense extends Model
{
    public const TYPE_BADGE = 'BADGE';
    public const TYPE_ETOILE = 'ETOILE';

    public const CONDITION_DEFI_REUSSI = 'DEFI_REUSSI';
    public const CONDITION_SALLE_VALIDEE = 'SALLE_VALIDEE';
    public const CONDITION_CHAPITRE_TERMINE = 'CHAPITRE_TERMINE';
    public const CONDITION_SCORE_MIN = 'SCORE_MIN';

    public const TYPES = [self::TYPE_BADGE, self::TYPE_ETOILE];
    public const CONDITIONS = [
        self::CONDITION_DEFI_REUSSI,
        self::CONDITION_SALLE_VALIDEE,
        self::CONDITION_CHAPITRE_TERMINE,
        self::CONDITION_SCORE_MIN,
    ];

    protected $table = 'regle_recompense';
    protected $primaryKey = 'idRegleRecompense';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'codeRegleRecompense',
        'nomRegleRecompense',
        'typeRecompense',
        'codeRecompense',
        'montantEtoiles',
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
            'montantEtoiles' => 'integer',
            'conditionIdSalle' => 'integer',
            'conditionIdDefi' => 'integer',
            'conditionIdChapitre' => 'integer',
            'conditionScoreMin' => 'float',
            'actif' => 'boolean',
            'dateCreationRegle' => 'datetime',
        ];
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(AttributionRecompense::class, 'idRegleRecompense', 'idRegleRecompense');
    }
}
