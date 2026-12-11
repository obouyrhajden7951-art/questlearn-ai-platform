<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionEtoile extends Model
{
    use HasFactory;

    public const TYPE_GAIN = 'GAIN';
    public const TYPE_PERTE = 'PERTE';

    protected $table = 'transaction_etoile';
    protected $primaryKey = 'idTransaction';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idTentative',
        'nombre',
        'typeTransaction',
        'motif',
        'dateTransaction',
    ];

    protected function casts(): array
    {
        return [
            'nombre' => 'integer',
            'dateTransaction' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class, 'idTentative', 'idTentative');
    }
}
