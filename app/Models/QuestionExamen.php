<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionExamen extends Model
{
    protected $table = 'question_examen';
    protected $primaryKey = 'idQuestionExamen';
    public $timestamps = false;

    public const TYPE_QCM = 'QCM';
    public const TYPE_TEXTE = 'TEXTE';
    public const TYPE_CODE = 'CODE';
    public const TYPE_AUTRE = 'AUTRE';

    protected $fillable = [
        'idExamen',
        'enonceQuestion',
        'typeQuestion',
        'baremeQuestion',
        'ordreQuestion',
        'criteresCorrection',
        'reponseAttendue',
    ];

    protected $casts = [
        'idQuestionExamen' => 'integer',
        'idExamen'         => 'integer',
        'baremeQuestion'   => 'float',
        'ordreQuestion'    => 'integer',
    ];

    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class, 'idExamen', 'idExamen');
    }

    public function options(): HasMany
    {
        return $this->hasMany(OptionExamen::class, 'idQuestionExamen', 'idQuestionExamen')->orderBy('ordreOption', 'asc');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseExamen::class, 'idQuestionExamen', 'idQuestionExamen');
    }

    public function isQcm(): bool
    {
        return $this->typeQuestion === self::TYPE_QCM;
    }
}
