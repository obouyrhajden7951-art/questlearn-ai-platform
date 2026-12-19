<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Chapitre extends Model
{
    use HasFactory;

    public const STATUT_BROUILLON = 'BROUILLON';
    public const STATUT_PUBLIE = 'PUBLIE';

    protected $table = 'chapitre';
    protected $primaryKey = 'idChapitre';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idCours',
        'titreChapitre',
        'descriptionChapitre',
        'ordreChapitre',
        'statutPublication',
    ];

    protected function casts(): array
    {
        return [
            'ordreChapitre' => 'integer',
        ];
    }

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function lecons(): HasMany
    {
        return $this->hasMany(Lecon::class, 'idChapitre', 'idChapitre')->orderBy('ordreLecon');
    }

    public function objectifsPedagogiques(): HasMany
    {
        return $this->hasMany(ObjectifPedagogique::class, 'idChapitre', 'idChapitre');
    }

    public function ressources(): HasManyThrough
    {
        return $this->hasManyThrough(Ressource::class, Lecon::class, 'idChapitre', 'idLecon', 'idChapitre', 'idLecon');
    }

    public function ressourcesDirectes(): HasMany
    {
        return $this->hasMany(Ressource::class, 'idChapitre', 'idChapitre')->orderBy('idRessource', 'asc');
    }

    public function salleJeu(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SalleJeu::class, 'idChapitre', 'idChapitre');
    }

    public function evaluation(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(EvaluationChapitre::class, 'idChapitre', 'idChapitre');
    }

    public function progressions(): HasMany
    {
        return $this->hasMany(ProgressionChapitre::class, 'idChapitre', 'idChapitre');
    }
}
