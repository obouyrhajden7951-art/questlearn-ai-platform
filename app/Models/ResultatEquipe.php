<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultatEquipe extends Model
{
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_VALIDEE = 'VALIDEE';
    public const STATUT_ECHOUEE = 'ECHOUEE';

    protected $table = 'resultat_equipe';
    protected $primaryKey = 'idResultatEquipe';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idEquipe',
        'scoreEquipe',
        'statutResultatEquipe',
        'detailsJson',
    ];

    protected function casts(): array
    {
        return [
            'scoreEquipe' => 'float',
            'detailsJson' => 'array',
            'dateCalcul' => 'datetime',
        ];
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(EquipeDefi::class, 'idEquipe', 'idEquipe');
    }
}
