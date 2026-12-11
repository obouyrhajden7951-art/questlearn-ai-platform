<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Utilisateur extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'ADMIN';
    public const ROLE_ETUDIANT = 'ETUDIANT';

    protected $table = 'utilisateur';
    protected $primaryKey = 'idUtilisateur';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'nomUtilisateur',
        'prenomUtilisateur',
        'email',
        'motDePasse',
        'role',
        'statutUtilisateur',
        'dateChoixPersonnage',
    ];

    protected $hidden = [
        'motDePasse',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'statutUtilisateur' => 'boolean',
            'dateCreationUtilisateur' => 'datetime',
            'dateChoixPersonnage' => 'datetime',
            'motDePasse' => 'hashed',
        ];
    }

    public function getAuthIdentifierName(): string
    {
        return $this->primaryKey;
    }

    public function getAuthPasswordName(): string
    {
        return 'motDePasse';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->motDePasse;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isEtudiant(): bool
    {
        return $this->role === self::ROLE_ETUDIANT;
    }

    public function isActive(): bool
    {
        return (bool) $this->statutUtilisateur;
    }

    public function cours(): HasMany
    {
        return $this->hasMany(Cours::class, 'idUtilisateurCreateur', 'idUtilisateur');
    }

    public function appartenances(): HasMany
    {
        return $this->hasMany(AppartenanceGroupe::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function appartenanceActive(): HasOne
    {
        return $this->hasOne(AppartenanceGroupe::class, 'idUtilisateur', 'idUtilisateur')
            ->where('statutAppartenanceGroupe', AppartenanceGroupe::STATUT_ACTIF);
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'appartenance_groupe', 'idUtilisateur', 'idGroupe')
            ->withPivot(['idAppartenance', 'dateDebutAppartenanceGroupe', 'dateFinAppartenanceGroupe', 'statutAppartenanceGroupe']);
    }

    public function groupeActuel(): ?Groupe
    {
        return $this->appartenanceActive?->groupe;
    }

    public function choixPersonnage(): HasOne
    {
        return $this->hasOne(ChoixPersonnage::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function personnageChoisi(): HasOneThrough
    {
        return $this->hasOneThrough(
            PersonnageIA::class,
            ChoixPersonnage::class,
            'idUtilisateur',
            'idPersonnage',
            'idUtilisateur',
            'idPersonnage'
        );
    }

    public function progressions(): HasMany
    {
        return $this->hasMany(ProgressionEtudiant::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function resultatsPositionnement(): HasMany
    {
        return $this->hasMany(ResultatPositionnement::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function dernierResultatPositionnement(): ?ResultatPositionnement
    {
        return $this->resultatsPositionnement()->latest('datePassage')->first();
    }
}
