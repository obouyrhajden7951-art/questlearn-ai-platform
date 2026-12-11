<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Cours extends Model
{
    use HasFactory;

    public const STATUT_BROUILLON = 'BROUILLON';
    public const STATUT_PUBLIE = 'PUBLIE';
    public const STATUT_ARCHIVE = 'ARCHIVE';

    protected $table = 'cours';
    protected $primaryKey = 'idCours';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateurCreateur',
        'titreCours',
        'descriptionCours',
        'statutCours',
        'cheminImageCouverture',
    ];

    protected function casts(): array
    {
        return [
            'dateCreationCours' => 'datetime',
        ];
    }

    public function isPublie(): bool
    {
        return $this->statutCours === self::STATUT_PUBLIE;
    }

    public function hasImageCouverture(): bool
    {
        return is_string($this->cheminImageCouverture) && $this->cheminImageCouverture !== '';
    }

    public function isBrouillon(): bool
    {
        return $this->statutCours === self::STATUT_BROUILLON;
    }

    public function isArchive(): bool
    {
        return $this->statutCours === self::STATUT_ARCHIVE;
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurCreateur', 'idUtilisateur');
    }

    public function chapitres(): HasMany
    {
        return $this->hasMany(Chapitre::class, 'idCours', 'idCours')->orderBy('ordreChapitre');
    }

    public function lecons(): HasManyThrough
    {
        return $this->hasManyThrough(Lecon::class, Chapitre::class, 'idCours', 'idChapitre', 'idCours', 'idChapitre');
    }

    public function parcours(): HasMany
    {
        return $this->hasMany(Parcours::class, 'idCours', 'idCours');
    }

    public function groupes(): HasMany
    {
        return $this->hasMany(Groupe::class, 'idCours', 'idCours');
    }
}
