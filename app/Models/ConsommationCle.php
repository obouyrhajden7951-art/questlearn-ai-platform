<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsommationCle extends Model
{
    public const CIBLE_SALLE = 'SALLE';
    public const CIBLE_DEFI = 'DEFI';

    protected $table = 'consommation_cle';
    protected $primaryKey = 'idConsommation';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idCle',
        'cibleType',
        'cibleId',
        'cleIdempotence',
        'dateConsommation',
    ];

    protected function casts(): array
    {
        return [
            'cibleId' => 'integer',
            'dateConsommation' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function cle(): BelongsTo
    {
        return $this->belongsTo(CleJeu::class, 'idCle', 'idCle');
    }
}
