<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalleJeu extends Model
{
    use HasFactory;

    public const TYPE_NIVEAU = 'NIVEAU';
    public const TYPE_TEST_FINAL = 'TEST_FINAL';

    protected $table = 'salle_jeu';
    protected $primaryKey = 'idSalle';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idChapitre',
        'nomSalle',
        'descriptionSalleJeu',
        'ordreSalleJeu',
        'typeSalle',
        'cheminImage3d',
        'cheminScene3d',
        'scoreMinimumSalle',
        'nbActivitesObligatoires',
        'activitesIndispensablesJson',
        'deblocageSequentielDefis',
        'cleRequiseCode',
    ];

    protected function casts(): array
    {
        return [
            'ordreSalleJeu' => 'integer',
            'scoreMinimumSalle' => 'float',
            'nbActivitesObligatoires' => 'integer',
            'activitesIndispensablesJson' => 'array',
            'deblocageSequentielDefis' => 'boolean',
        ];
    }

    public function isNiveau(): bool
    {
        return $this->typeSalle === self::TYPE_NIVEAU;
    }

    public function isTestFinal(): bool
    {
        return $this->typeSalle === self::TYPE_TEST_FINAL;
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }

    public function defis(): HasMany
    {
        return $this->hasMany(Defi::class, 'idSalle', 'idSalle')
            ->orderBy('ordreDefi')
            ->orderBy('idDefi');
    }

    public function etapesParcours(): HasMany
    {
        return $this->hasMany(EtapeParcours::class, 'idSalle', 'idSalle');
    }

    public function parcours(): BelongsToMany
    {
        return $this->belongsToMany(Parcours::class, 'etape_parcours', 'idSalle', 'idParcours')
            ->withPivot(['idEtape', 'ordreEtapeParcours']);
    }

    public function progressions(): HasMany
    {
        return $this->hasMany(ProgressionEtudiant::class, 'idSalle', 'idSalle');
    }
}
