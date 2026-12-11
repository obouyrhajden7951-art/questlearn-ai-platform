<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionXP extends Model
{
    protected $table = 'transaction_xp';
    protected $primaryKey = 'idTransactionXP';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idRegleXP',
        'montantXP',
        'idTentative',
        'idProgression',
        'idParcours',
        'cleIdempotence',
        'motif',
        'dateTransactionXP',
    ];

    protected function casts(): array
    {
        return [
            'montantXP' => 'integer',
            'dateTransactionXP' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function regle(): BelongsTo
    {
        return $this->belongsTo(RegleXP::class, 'idRegleXP', 'idRegleXP');
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class, 'idTentative', 'idTentative');
    }

    public function progression(): BelongsTo
    {
        return $this->belongsTo(ProgressionEtudiant::class, 'idProgression', 'idProgression');
    }

    public function parcours(): BelongsTo
    {
        return $this->belongsTo(Parcours::class, 'idParcours', 'idParcours');
    }
}
