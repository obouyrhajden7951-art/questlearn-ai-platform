<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiGenerationLog extends Model
{
    public const STATUT_SUCCES = 'SUCCES';
    public const STATUT_ECHEC = 'ECHEC';
    public const STATUT_QUOTA_ATTEINT = 'QUOTA_ATTEINT';

    protected $table = 'ai_generation_log';
    protected $primaryKey = 'idLog';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idCours',
        'idChapitre',
        'idLecon',
        'idDefi',
        'provider',
        'modele',
        'typeActivite',
        'statut',
        'promptTokens',
        'completionTokens',
        'totalTokens',
        'latenceMs',
        'messageErreur',
        'parametresJson',
        'dateCreation',
    ];

    protected function casts(): array
    {
        return [
            'promptTokens' => 'integer',
            'completionTokens' => 'integer',
            'totalTokens' => 'integer',
            'latenceMs' => 'integer',
            'parametresJson' => 'array',
            'dateCreation' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function defi(): BelongsTo
    {
        return $this->belongsTo(Defi::class, 'idDefi', 'idDefi');
    }
}
