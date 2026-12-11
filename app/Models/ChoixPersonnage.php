<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChoixPersonnage extends Model
{
    use HasFactory;

    protected $table = 'choix_personnage';
    protected $primaryKey = 'idChoix';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idPersonnage',
        'dateChoix',
    ];

    protected function casts(): array
    {
        return [
            'dateChoix' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function personnage(): BelongsTo
    {
        return $this->belongsTo(PersonnageIA::class, 'idPersonnage', 'idPersonnage');
    }
}
