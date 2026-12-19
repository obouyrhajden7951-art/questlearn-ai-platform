<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ressource extends Model
{
    use HasFactory;

    public const TYPE_PDF = 'PDF';
    public const TYPE_VIDEO = 'VIDEO';
    public const TYPE_IMAGE = 'IMAGE';
    public const TYPE_SCHEMA = 'SCHEMA';
    public const TYPE_AUTRE = 'AUTRE';

    public const TYPES = [
        self::TYPE_PDF,
        self::TYPE_VIDEO,
        self::TYPE_IMAGE,
        self::TYPE_SCHEMA,
        self::TYPE_AUTRE,
    ];

    protected $table = 'ressource';
    protected $primaryKey = 'idRessource';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idLecon',
        'idChapitre',
        'titreRessource',
        'typeRessource',
        'cheminFichier',
        'urlExterne',
        'descriptionRessource',
        'tailleOctets',
        'mimeTypeReel',
        'estTelechargeable',
        'estPresentation',
    ];

    protected function casts(): array
    {
        return [
            'dateAjout' => 'datetime',
            'tailleOctets' => 'integer',
            'estTelechargeable' => 'boolean',
            'estPresentation' => 'boolean',
        ];
    }

    public function lecon(): BelongsTo
    {
        return $this->belongsTo(Lecon::class, 'idLecon', 'idLecon');
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }

    public function transcription(): HasOne
    {
        return $this->hasOne(Transcription::class, 'idRessource', 'idRessource');
    }
}
