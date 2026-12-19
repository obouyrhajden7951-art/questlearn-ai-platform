<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilisationCodeAcces extends Model
{
    protected $table = 'utilisation_code_acces';
    protected $primaryKey = 'idUtilisationCode';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idCodeAcces',
        'idUtilisateur',
        'idCours',
        'idGroupe',
        'dateUtilisation',
        'ipAdresse',
    ];

    protected function casts(): array
    {
        return [
            'dateUtilisation' => 'datetime',
        ];
    }

    public function codeAcces(): BelongsTo
    {
        return $this->belongsTo(CodeAccesCours::class, 'idCodeAcces', 'idCodeAcces');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'idGroupe', 'idGroupe');
    }
}
