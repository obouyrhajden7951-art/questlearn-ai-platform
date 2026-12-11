<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UtilisationIndice extends Model
{
    use HasFactory;

    protected $table = 'utilisation_indice';
    protected $primaryKey = 'idUtilisation';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idIndice',
        'idTentative',
        'dateUtilisation',
    ];

    protected function casts(): array
    {
        return [
            'dateUtilisation' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function indice(): BelongsTo
    {
        return $this->belongsTo(Indice::class, 'idIndice', 'idIndice');
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class, 'idTentative', 'idTentative');
    }
}
