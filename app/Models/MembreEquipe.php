<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembreEquipe extends Model
{
    public const ROLE_CHEF = 'CHEF';
    public const ROLE_MEMBRE = 'MEMBRE';

    protected $table = 'membre_equipe';
    protected $primaryKey = 'idMembre';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idEquipe',
        'idUtilisateur',
        'roleMembre',
    ];

    protected function casts(): array
    {
        return [
            'dateAdhesion' => 'datetime',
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
}
