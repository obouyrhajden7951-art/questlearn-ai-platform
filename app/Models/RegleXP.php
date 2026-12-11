<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegleXP extends Model
{
    protected $table = 'regle_xp';
    protected $primaryKey = 'idRegleXP';
    public $incrementing = true;
    protected $keyType = 'int';

    public const CREATED_AT = 'dateCreationRegleXP';
    public const UPDATED_AT = 'dateMiseAJourRegleXP';

    protected $fillable = [
        'codeRegleXP',
        'nomRegleXP',
        'descriptionRegleXP',
        'montantXP',
        'versionRegle',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'montantXP' => 'integer',
            'versionRegle' => 'integer',
            'actif' => 'boolean',
            'dateCreationRegleXP' => 'datetime',
            'dateMiseAJourRegleXP' => 'datetime',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(TransactionXP::class, 'idRegleXP', 'idRegleXP');
    }
}
