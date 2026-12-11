<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionDefi extends Model
{
    use HasFactory;

    public const TYPE_QCM = 'QCM';
    public const TYPE_TEXTE = 'TEXTE';
    public const TYPE_ASSOCIATION = 'ASSOCIATION';
    public const TYPE_AUTRE = 'AUTRE';

    public const TYPES = [
        self::TYPE_QCM,
        self::TYPE_TEXTE,
        self::TYPE_ASSOCIATION,
        self::TYPE_AUTRE,
    ];

    protected $table = 'question_defi';
    protected $primaryKey = 'idQuestion';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idDefi',
        'enonceQuestionDefi',
        'typeQuestionDefi',
        'baremeQuestionDefi',
        'ordreQuestionDefi',
    ];

    protected function casts(): array
    {
        return [
            'baremeQuestionDefi' => 'float',
            'ordreQuestionDefi' => 'integer',
        ];
    }

    public function defi(): BelongsTo
    {
        return $this->belongsTo(Defi::class, 'idDefi', 'idDefi');
    }

    public function options(): HasMany
    {
        return $this->hasMany(OptionReponse::class, 'idQuestion', 'idQuestion');
    }
}
