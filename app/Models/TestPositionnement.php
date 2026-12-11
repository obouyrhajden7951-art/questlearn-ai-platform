<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestPositionnement extends Model
{
    use HasFactory;

    protected $table = 'test_positionnement';
    protected $primaryKey = 'idTest';
    public $timestamps = false;

    protected $fillable = [
        'idGroupe',
        'idCours',
        'titreTestPositionnement',
        'descriptionTestPositionnement',
        'dureeMinutes',
        'dateCreationTestPositionnement',
    ];

    protected function casts(): array
    {
        return [
            'dureeMinutes' => 'integer',
            'dateCreationTestPositionnement' => 'datetime',
        ];
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'idGroupe', 'idGroupe');
    }

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuestionTest::class, 'idTest', 'idTest')
            ->orderBy('idQuestionTest', 'asc');
    }

    public function resultats(): HasMany
    {
        return $this->hasMany(ResultatPositionnement::class, 'idTest', 'idTest');
    }

    public function baremeTotal(): float
    {
        return (float) $this->questions()->sum('baremeQuestionTest');
    }
}
