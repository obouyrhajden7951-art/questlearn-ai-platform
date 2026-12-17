<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EvaluationChapitre extends Model
{
    use HasFactory;

    protected $table = 'evaluation_chapitre';
    protected $primaryKey = 'idEvaluationChapitre';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idChapitre',
        'titreEvaluation',
        'descriptionEvaluation',
        'scoreMinimum',
        'dureeEstimeeMinutes',
        'questionsJson',
        'estPubliee',
        'dateCreation',
    ];

    protected function casts(): array
    {
        return [
            'scoreMinimum' => 'float',
            'dureeEstimeeMinutes' => 'integer',
            'questionsJson' => 'array',
            'estPubliee' => 'boolean',
            'dateCreation' => 'datetime',
        ];
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }

    public function resultats(): HasMany
    {
        return $this->hasMany(ResultatEvaluationChapitre::class, 'idEvaluationChapitre', 'idEvaluationChapitre');
    }
}
