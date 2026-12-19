<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecon extends Model
{
    use HasFactory;

    public const STATUT_BROUILLON = 'BROUILLON';
    public const STATUT_PUBLIE = 'PUBLIE';

    protected $table = 'lecon';
    protected $primaryKey = 'idLecon';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idChapitre',
        'titreLecon',
        'contenuLecon',
        'ordreLecon',
        'statutPublication',
        'dureeEstimeeMinutes',
        'pagesLecon',
        'blocsInteractifs',
    ];

    protected function casts(): array
    {
        return [
            'ordreLecon' => 'integer',
            'dureeEstimeeMinutes' => 'integer',
            'pagesLecon' => 'array',
            'blocsInteractifs' => 'array',
        ];
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }

    public function ressources(): HasMany
    {
        return $this->hasMany(Ressource::class, 'idLecon', 'idLecon');
    }
}
