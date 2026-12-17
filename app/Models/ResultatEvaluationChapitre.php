<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultatEvaluationChapitre extends Model
{
    use HasFactory;

    protected $table = 'resultat_evaluation_chapitre';
    protected $primaryKey = 'idResultatEvaluation';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idEvaluationChapitre',
        'idUtilisateur',
        'scoreObtenu',
        'estReussi',
        'reponsesJson',
        'feedbackJson',
        'dateSoumission',
    ];

    protected function casts(): array
    {
        return [
            'scoreObtenu' => 'float',
            'estReussi' => 'boolean',
            'reponsesJson' => 'array',
            'feedbackJson' => 'array',
            'dateSoumission' => 'datetime',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(EvaluationChapitre::class, 'idEvaluationChapitre', 'idEvaluationChapitre');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }
}
