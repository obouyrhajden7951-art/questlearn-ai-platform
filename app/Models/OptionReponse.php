<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionReponse extends Model
{
    use HasFactory;

    protected $table = 'option_reponse';
    protected $primaryKey = 'idOption';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idQuestion',
        'texteOptionReponse',
        'estCorrecteOptionReponse',
    ];

    protected function casts(): array
    {
        return [
            'estCorrecteOptionReponse' => 'boolean',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionDefi::class, 'idQuestion', 'idQuestion');
    }
}
