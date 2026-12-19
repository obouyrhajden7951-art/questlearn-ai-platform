<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttributionRecompense extends Model
{
    protected $table = 'attribution_recompense';
    protected $primaryKey = 'idAttributionRecompense';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idRegleRecompense',
        'cleIdempotence',
        'contexteAttribution',
        'dateAttribution',
    ];

    protected function casts(): array
    {
        return [
            'contexteAttribution' => 'array',
            'dateAttribution' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function regle(): BelongsTo
    {
        return $this->belongsTo(RegleRecompense::class, 'idRegleRecompense', 'idRegleRecompense');
    }
}
