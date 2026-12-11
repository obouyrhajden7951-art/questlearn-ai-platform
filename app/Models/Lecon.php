<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecon extends Model
{
    use HasFactory;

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
    ];

    protected function casts(): array
    {
        return [
            'ordreLecon' => 'integer',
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
