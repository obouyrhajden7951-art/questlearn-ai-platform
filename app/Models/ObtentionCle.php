<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObtentionCle extends Model
{
    protected $table = 'obtention_cle';
    protected $primaryKey = 'idObtention';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idCle',
        'cleIdempotence',
        'contexteObtention',
        'dateObtention',
    ];

    protected function casts(): array
    {
        return [
            'contexteObtention' => 'array',
            'dateObtention' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function cle(): BelongsTo
    {
        return $this->belongsTo(CleJeu::class, 'idCle', 'idCle');
    }
}
