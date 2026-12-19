<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DecisionCompte extends Model
{
    protected $table = 'decision_compte';
    protected $primaryKey = 'idDecisionCompte';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idAdmin',
        'ancienStatut',
        'nouveauStatut',
        'motif',
        'dateDecision',
    ];

    protected function casts(): array
    {
        return [
            'dateDecision' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idAdmin', 'idUtilisateur');
    }
}
