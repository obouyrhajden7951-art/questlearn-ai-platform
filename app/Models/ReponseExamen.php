<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReponseExamen extends Model
{
    protected $table = 'reponse_examen';
    protected $primaryKey = 'idReponseExamen';
    public $timestamps = false;

    public const STATUT_EN_ATTENTE = 'EN_ATTENTE';
    public const STATUT_PROPOSEE_IA = 'PROPOSEE_IA';
    public const STATUT_VALIDEE = 'VALIDEE';

    protected $fillable = [
        'idSoumission',
        'idQuestionExamen',
        'idOptionExamen',
        'texteReponse',
        'scoreObtenu',
        'scoreProposeIA',
        'justificationIA',
        'statutCorrection',
        'commentaireEnseignant',
    ];

    protected $casts = [
        'idReponseExamen'  => 'integer',
        'idSoumission'     => 'integer',
        'idQuestionExamen' => 'integer',
        'idOptionExamen'   => 'integer',
        'scoreObtenu'      => 'float',
        'scoreProposeIA'   => 'float',
    ];

    public function soumission(): BelongsTo
    {
        return $this->belongsTo(SoumissionExamen::class, 'idSoumission', 'idSoumission');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionExamen::class, 'idQuestionExamen', 'idQuestionExamen');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(OptionExamen::class, 'idOptionExamen', 'idOptionExamen');
    }
}
