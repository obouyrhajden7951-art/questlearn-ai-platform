<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parcours extends Model
{
    use HasFactory;

    public const STATUT_BROUILLON = 'BROUILLON';
    public const STATUT_ACTIF = 'ACTIF';
    public const STATUT_TERMINE = 'TERMINE';

    protected $table = 'parcours';
    protected $primaryKey = 'idParcours';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idCours',
        'nomParcours',
        'descriptionParcours',
        'statutParcours',
    ];

    protected function casts(): array
    {
        return [
            'dateCreationParcours' => 'datetime',
        ];
    }

    public function isActif(): bool
    {
        return $this->statutParcours === self::STATUT_ACTIF;
    }

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function groupes(): HasMany
    {
        return $this->hasMany(Groupe::class, 'idParcours', 'idParcours');
    }

    public function etapes(): HasMany
    {
        return $this->hasMany(EtapeParcours::class, 'idParcours', 'idParcours')->orderBy('ordreEtapeParcours');
    }

    public function salles(): BelongsToMany
    {
        return $this->belongsToMany(SalleJeu::class, 'etape_parcours', 'idParcours', 'idSalle')
            ->withPivot(['idEtape', 'ordreEtapeParcours'])
            ->orderByPivot('ordreEtapeParcours');
    }
}
