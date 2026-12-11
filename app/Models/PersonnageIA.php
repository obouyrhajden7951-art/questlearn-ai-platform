<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonnageIA extends Model
{
    use HasFactory;

    public const GENRE_MASCULIN = 'MASCULIN';
    public const GENRE_FEMININ = 'FEMININ';
    public const TYPE_MASCULIN = self::GENRE_MASCULIN;
    public const TYPE_FEMININ = self::GENRE_FEMININ;

    public const GENRES = [
        self::GENRE_MASCULIN,
        self::GENRE_FEMININ,
    ];

    protected $table = 'personnage_ia';
    protected $primaryKey = 'idPersonnage';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'nomPersonnageIA',
        'typePersonnage',
        'descriptionPersonnageIA',
        'imagePersonnage',
        'modele3d',
        'animationIdle',
        'animationMarche',
    ];

    public function choix(): HasMany
    {
        return $this->hasMany(ChoixPersonnage::class, 'idPersonnage', 'idPersonnage');
    }

    public function etudiants(): BelongsToMany
    {
        return $this->belongsToMany(Utilisateur::class, 'choix_personnage', 'idPersonnage', 'idUtilisateur')
            ->withPivot(['idChoix', 'dateChoix']);
    }
}
