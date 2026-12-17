<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressionLecon extends Model
{
    public const STATUT_NON_COMMENCE = 'NON_COMMENCE';
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_TERMINEE = 'TERMINEE';

    protected $table = 'progression_lecon';
    protected $primaryKey = 'idProgressionLecon';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idLecon',
        'statutLecon',
        'pourcentage',
        'blocsCompletesJson',
        'scoreVerification',
        'dateDebut',
        'dateCompletion',
    ];

    protected function casts(): array
    {
        return [
            'pourcentage' => 'float',
            'blocsCompletesJson' => 'array',
            'scoreVerification' => 'float',
            'dateDebut' => 'datetime',
            'dateCompletion' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function lecon(): BelongsTo
    {
        return $this->belongsTo(Lecon::class, 'idLecon', 'idLecon');
    }
}
