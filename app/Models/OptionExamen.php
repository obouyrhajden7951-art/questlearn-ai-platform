<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionExamen extends Model
{
    protected $table = 'option_examen';
    protected $primaryKey = 'idOptionExamen';
    public $timestamps = false;

    protected $fillable = [
        'idQuestionExamen',
        'texteOption',
        'estCorrecte',
        'ordreOption',
    ];

    protected $casts = [
        'idOptionExamen'   => 'integer',
        'idQuestionExamen' => 'integer',
        'estCorrecte'      => 'boolean',
        'ordreOption'      => 'integer',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionExamen::class, 'idQuestionExamen', 'idQuestionExamen');
    }
}
