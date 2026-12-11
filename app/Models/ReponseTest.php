<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReponseTest extends Model
{
    use HasFactory;

    protected $table = 'reponse_test';
    protected $primaryKey = 'idReponseTest';
    public $timestamps = false;

    protected $fillable = [
        'idResultat',
        'idQuestionTest',
        'idOptionTest',
        'contenuReponseTest',
        'estCorrecteReponseTest',
    ];

    protected function casts(): array
    {
        return [
            'estCorrecteReponseTest' => 'boolean',
        ];
    }

    public function resultat(): BelongsTo
    {
        return $this->belongsTo(ResultatPositionnement::class, 'idResultat', 'idResultat');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuestionTest::class, 'idQuestionTest', 'idQuestionTest');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(OptionTest::class, 'idOptionTest', 'idOptionTest');
    }
}
