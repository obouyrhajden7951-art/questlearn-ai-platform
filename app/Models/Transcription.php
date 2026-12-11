<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transcription extends Model
{
    use HasFactory;

    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_TERMINEE = 'TERMINEE';
    public const STATUT_ECHEC = 'ECHEC';

    protected $table = 'transcription';
    protected $primaryKey = 'idTranscription';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idRessource',
        'texte',
        'langue',
        'statutTranscription',
    ];

    public function ressource(): BelongsTo
    {
        return $this->belongsTo(Ressource::class, 'idRessource', 'idRessource');
    }
}
