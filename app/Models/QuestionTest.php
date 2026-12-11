<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionTest extends Model
{
    use HasFactory;

    public const TYPE_QCM = 'QCM';
    public const TYPE_TEXTE = 'TEXTE';
    public const TYPE_AUTRE = 'AUTRE';

    protected $table = 'question_test';
    protected $primaryKey = 'idQuestionTest';
    public $timestamps = false;

    protected $fillable = [
        'idTest',
        'enonceQuestionTest',
        'typeQuestionTest',
        'baremeQuestionTest',
    ];

    protected function casts(): array
    {
        return [
            'baremeQuestionTest' => 'float',
        ];
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(TestPositionnement::class, 'idTest', 'idTest');
    }

    public function options(): HasMany
    {
        return $this->hasMany(OptionTest::class, 'idQuestionTest', 'idQuestionTest')
            ->orderBy('idOptionTest', 'asc');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseTest::class, 'idQuestionTest', 'idQuestionTest');
    }
}
