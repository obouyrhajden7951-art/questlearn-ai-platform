<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResultatPositionnement extends Model
{
    use HasFactory;

    public const NIVEAU_DEBUTANT = 'DEBUTANT';
    public const NIVEAU_INTERMEDIAIRE = 'INTERMEDIAIRE';
    public const NIVEAU_AVANCE = 'AVANCE';

    public const STATUT_EN_ATTENTE = 'EN_ATTENTE';

    public const STATUT_VALIDE = 'VALIDE';

    public const STATUT_REVISE = 'REVISE';

    public const STATUTS_VALIDATION = [
        self::STATUT_EN_ATTENTE,
        self::STATUT_VALIDE,
        self::STATUT_REVISE,
    ];

    protected $table = 'resultat_positionnement';
    protected $primaryKey = 'idResultat';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idTest',
        'scoreResultatPositionnement',
        'niveauEstime',
        'datePassage',
        'statutValidation',
        'commentaireAdmin',
        'idAdminValidateur',
        'dateValidationDiagnostic',
    ];

    protected function casts(): array
    {
        return [
            'scoreResultatPositionnement' => 'float',
            'datePassage' => 'datetime',
            'dateValidationDiagnostic' => 'datetime',
        ];
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idAdminValidateur', 'idUtilisateur');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(TestPositionnement::class, 'idTest', 'idTest');
    }

    public function reponses(): HasMany
    {
        return $this->hasMany(ReponseTest::class, 'idResultat', 'idResultat');
    }
}
