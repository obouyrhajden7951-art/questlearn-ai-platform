<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Groupe extends Model
{
    use HasFactory;

    public const STATUT_ACTIF = 'ACTIF';
    public const STATUT_INACTIF = 'INACTIF';
    public const STATUT_ARCHIVE = 'ARCHIVE';

    protected $table = 'groupe';
    protected $primaryKey = 'idGroupe';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idCours',
        'idParcours',
        'nomGroupe',
        'descriptionGroupe',
        'statutGroupe',
        'dateArchivage',
    ];

    protected function casts(): array
    {
        return [
            'dateCreationGroupe' => 'datetime',
            'dateArchivage' => 'datetime',
        ];
    }

    public function isActif(): bool
    {
        return $this->statutGroupe === self::STATUT_ACTIF;
    }

    public function isArchive(): bool
    {
        return $this->statutGroupe === self::STATUT_ARCHIVE;
    }

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function coursAssocies(): BelongsToMany
    {
        return $this->belongsToMany(Cours::class, 'groupe_cours', 'idGroupe', 'idCours')
            ->withPivot(['idGroupeCours', 'idParcours', 'estPrincipal', 'dateAssociation']);
    }

    public function parcours(): BelongsTo
    {
        return $this->belongsTo(Parcours::class, 'idParcours', 'idParcours');
    }

    public function appartenances(): HasMany
    {
        return $this->hasMany(AppartenanceGroupe::class, 'idGroupe', 'idGroupe');
    }

    public function appartenancesActives(): HasMany
    {
        return $this->hasMany(AppartenanceGroupe::class, 'idGroupe', 'idGroupe')
            ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF);
    }

    public function etudiantsActifs(): BelongsToMany
    {
        return $this->belongsToMany(Utilisateur::class, 'appartenance_groupe', 'idGroupe', 'idUtilisateur')
            ->wherePivot('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF)
            ->withPivot(['idAppartenance', 'dateDebutAppartenanceGroupe', 'dateFinAppartenanceGroupe', 'statutAppartenanceGroupe']);
    }

    public function etudiantsHistorique(): BelongsToMany
    {
        return $this->belongsToMany(Utilisateur::class, 'appartenance_groupe', 'idGroupe', 'idUtilisateur')
            ->withPivot(['idAppartenance', 'dateDebutAppartenanceGroupe', 'dateFinAppartenanceGroupe', 'statutAppartenanceGroupe']);
    }

    public function testsPositionnement(): HasMany
    {
        return $this->hasMany(TestPositionnement::class, 'idGroupe', 'idGroupe');
    }
}
