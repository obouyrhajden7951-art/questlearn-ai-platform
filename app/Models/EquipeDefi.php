<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EquipeDefi extends Model
{
    public const STATUT_ACTIVE = 'ACTIVE';
    public const STATUT_TERMINEE = 'TERMINEE';
    public const STATUT_ANNULEE = 'ANNULEE';

    protected $table = 'equipe_defi';
    protected $primaryKey = 'idEquipe';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idDefi',
        'nomEquipe',
        'codeInvitation',
        'idCreateur',
        'statutEquipe',
        'tailleMax',
    ];

    protected function casts(): array
    {
        return [
            'tailleMax' => 'integer',
            'dateCreationEquipe' => 'datetime',
        ];
    }

    public function defi(): BelongsTo
    {
        return $this->belongsTo(Defi::class, 'idDefi', 'idDefi');
    }

    public function createur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idCreateur', 'idUtilisateur');
    }

    public function membres(): HasMany
    {
        return $this->hasMany(MembreEquipe::class, 'idEquipe', 'idEquipe');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(ContributionEquipe::class, 'idEquipe', 'idEquipe');
    }

    public function resultat(): HasOne
    {
        return $this->hasOne(ResultatEquipe::class, 'idEquipe', 'idEquipe');
    }
}
