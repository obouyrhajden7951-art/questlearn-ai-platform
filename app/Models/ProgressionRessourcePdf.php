<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressionRessourcePdf extends Model
{
    protected $table = 'progression_ressource_pdf';
    protected $primaryKey = 'idProgressionPdf';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idRessource',
        'dernierePage',
        'totalPages',
        'pourcentageLecture',
        'dateDerniereLecture',
    ];

    protected function casts(): array
    {
        return [
            'dernierePage' => 'integer',
            'totalPages' => 'integer',
            'pourcentageLecture' => 'float',
            'dateDerniereLecture' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function ressource(): BelongsTo
    {
        return $this->belongsTo(Ressource::class, 'idRessource', 'idRessource');
    }
}
