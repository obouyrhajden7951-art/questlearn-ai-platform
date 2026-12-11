<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaitriseNotion extends Model
{
    use HasFactory;

    public const NIVEAU_NON_ACQUISE = 'NON_ACQUISE';
    public const NIVEAU_EN_COURS = 'EN_COURS';
    public const NIVEAU_ACQUISE = 'ACQUISE';

    protected $table = 'maitrise_notion';
    protected $primaryKey = 'idMaitrise';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idNotion',
        'niveauMaitrise',
        'scoreMoyen',
        'dateMiseAJour',
    ];

    protected function casts(): array
    {
        return [
            'scoreMoyen' => 'float',
            'dateMiseAJour' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function notion(): BelongsTo
    {
        return $this->belongsTo(NotionPedagogique::class, 'idNotion', 'idNotion');
    }
}
