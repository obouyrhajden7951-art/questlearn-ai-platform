<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodeAccesCours extends Model
{
    protected $table = 'code_acces_cours';
    protected $primaryKey = 'idCodeAcces';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idCours',
        'idGroupe',
        'codeHash',
        'prefixeCode',
        'libelle',
        'estActif',
        'dateExpiration',
        'maxUtilisations',
        'nbUtilisations',
        'creePar',
        'dateCreation',
        'dateModification',
    ];

    protected $hidden = [
        'codeHash',
    ];

    protected function casts(): array
    {
        return [
            'estActif' => 'boolean',
            'dateExpiration' => 'datetime',
            'dateCreation' => 'datetime',
            'dateModification' => 'datetime',
            'maxUtilisations' => 'integer',
            'nbUtilisations' => 'integer',
        ];
    }

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'idGroupe', 'idGroupe');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'creePar', 'idUtilisateur');
    }

    public function utilisations(): HasMany
    {
        return $this->hasMany(UtilisationCodeAcces::class, 'idCodeAcces', 'idCodeAcces')
            ->orderByDesc('idUtilisationCode');
    }

    public function isExpired(): bool
    {
        return $this->dateExpiration !== null && $this->dateExpiration->isPast();
    }

    public function isQuotaReached(): bool
    {
        return $this->maxUtilisations !== null && $this->nbUtilisations >= $this->maxUtilisations;
    }
}
