<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionTest extends Model
{
    use HasFactory;

    protected $table = 'option_test';
    protected $primaryKey = 'idOptionTest';
    public $timestamps = false;

    protected $fillable = [
        'idQuestionTest',
        'texteOptionTest',
        'estCorrecteOptionTest',
    ];

    protected function casts(): array
    {
        return [
            'estCorrecteOptionTest' => 'boolean',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionTest::class, 'idQuestionTest', 'idQuestionTest');
    }
}
