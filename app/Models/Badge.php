<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Badge extends Model
{
    protected $table = 'badge';
    protected $primaryKey = 'idBadge';
    public $incrementing = true;
    protected $keyType = 'int';

    public const CREATED_AT = 'dateCreationBadge';
    public const UPDATED_AT = 'dateMiseAJourBadge';

    protected $fillable = [
        'codeBadge',
        'nomBadge',
        'descriptionBadge',
        'iconeBadge',
        'categorieBadge',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'actif' => 'boolean',
            'dateCreationBadge' => 'datetime',
            'dateMiseAJourBadge' => 'datetime',
        ];
    }

    public function obtentions(): HasMany
    {
        return $this->hasMany(ObtentionBadge::class, 'idBadge', 'idBadge');
    }
}
