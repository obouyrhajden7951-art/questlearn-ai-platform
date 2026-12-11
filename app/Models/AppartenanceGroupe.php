<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppartenanceGroupe extends Model
{
    use HasFactory;

    public const STATUT_ACTIF = 'ACTIF';
    public const STATUT_TERMINE = 'TERMINE';

    protected $table = 'appartenance_groupe';
    protected $primaryKey = 'idAppartenance';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idGroupe',
        'dateDebutAppartenanceGroupe',
        'dateFinAppartenanceGroupe',
        'statutAppartenanceGroupe',
    ];

    protected function casts(): array
    {
        return [
            'dateDebutAppartenanceGroupe' => 'datetime',
            'dateFinAppartenanceGroupe' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'idGroupe', 'idGroupe');
    }

    public function isActif(): bool
    {
        return $this->statutAppartenanceGroupe === self::STATUT_ACTIF;
    }
}
