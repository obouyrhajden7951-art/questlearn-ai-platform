<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressionEtudiant extends Model
{
    use HasFactory;

    public const STATUT_VERROUILLEE = 'VERROUILLEE';
    public const STATUT_DEBLOQUEE = 'DEBLOQUEE';
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_TERMINEE = 'TERMINEE';

    public const SOURCE_AUTOMATIQUE = 'AUTOMATIQUE';
    public const SOURCE_ADMINISTRATEUR = 'ADMINISTRATEUR';

    protected $table = 'progression_etudiant';
    protected $primaryKey = 'idProgression';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idSalle',
        'statutProgressionEtudiant',
        'scoreSalle',
        'dateDeblocage',
        'dateCompletion',
        'sourceDeblocage',
    ];

    protected function casts(): array
    {
        return [
            'scoreSalle' => 'float',
            'dateDeblocage' => 'datetime',
            'dateCompletion' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(SalleJeu::class, 'idSalle', 'idSalle');
    }
}
