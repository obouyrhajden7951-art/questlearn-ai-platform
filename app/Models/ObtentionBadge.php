<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObtentionBadge extends Model
{
    protected $table = 'obtention_badge';
    protected $primaryKey = 'idObtentionBadge';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idBadge',
        'dateObtention',
        'contexteObtention',
    ];

    protected function casts(): array
    {
        return [
            'dateObtention' => 'datetime',
            'contexteObtention' => 'array',
        ];
    }

    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class, 'idBadge', 'idBadge');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }
}
