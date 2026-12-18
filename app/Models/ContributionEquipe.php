<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContributionEquipe extends Model
{
    protected $table = 'contribution_equipe';
    protected $primaryKey = 'idContribution';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idEquipe',
        'idUtilisateur',
        'idQuestion',
        'idTentative',
        'contenuContribution',
        'pointsObtenus',
    ];

    protected function casts(): array
    {
        return [
            'pointsObtenus' => 'float',
            'dateContribution' => 'datetime',
        ];
    }

    public function equipe(): BelongsTo
    {
        return $this->belongsTo(EquipeDefi::class, 'idEquipe', 'idEquipe');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionDefi::class, 'idQuestion', 'idQuestion');
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class, 'idTentative', 'idTentative');
    }
}
