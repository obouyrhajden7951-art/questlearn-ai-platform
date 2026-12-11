<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReponseEtudiant extends Model
{
    use HasFactory;

    protected $table = 'reponse_etudiant';
    protected $primaryKey = 'idReponse';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idTentative',
        'idQuestion',
        'idOption',
        'contenuReponseEtudiant',
        'estCorrecteReponseEtudiant',
        'numeroEssai',
        'pointsObtenus',
        'dateReponse',
    ];

    protected function casts(): array
    {
        return [
            'estCorrecteReponseEtudiant' => 'boolean',
            'numeroEssai' => 'integer',
            'pointsObtenus' => 'float',
            'dateReponse' => 'datetime',
        ];
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class, 'idTentative', 'idTentative');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionDefi::class, 'idQuestion', 'idQuestion');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(OptionReponse::class, 'idOption', 'idOption');
    }
}
