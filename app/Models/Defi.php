<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Defi extends Model
{
    use HasFactory;

    public const TYPE_QCM = 'QCM';
    public const TYPE_VRAI_FAUX = 'VRAI_FAUX';
    public const TYPE_OUVERT = 'OUVERT';
    public const TYPE_ASSOCIATION = 'ASSOCIATION';
    public const TYPE_VIDEO_INTERACTIVE = 'VIDEO_INTERACTIVE';
    public const TYPE_GLISSER_DEPOSER = 'GLISSER_DEPOSER';
    public const TYPE_DEBUG = 'DEBUG';
    public const TYPE_ENIGME = 'ENIGME';
    public const TYPE_AUTRE = 'AUTRE';

    public const TYPES = [
        self::TYPE_QCM,
        self::TYPE_VRAI_FAUX,
        self::TYPE_OUVERT,
        self::TYPE_ASSOCIATION,
        self::TYPE_VIDEO_INTERACTIVE,
        self::TYPE_GLISSER_DEPOSER,
        self::TYPE_DEBUG,
        self::TYPE_ENIGME,
        self::TYPE_AUTRE,
    ];

    public const STATUT_A_VALIDER = 'A_VALIDER';
    public const STATUT_VALIDE = 'VALIDE';
    public const STATUT_REFUSE = 'REFUSE';

    public const STATUTS = [
        self::STATUT_A_VALIDER,
        self::STATUT_VALIDE,
        self::STATUT_REFUSE,
    ];

    protected $table = 'defi';
    protected $primaryKey = 'idDefi';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idSalle',
        'idUtilisateurValidateur',
        'idAnalyse',
        'titreDefi',
        'consigne',
        'typeDefi',
        'contenuConfiguration',
        'scoreMinimum',
        'statutValidation',
        'dateGeneration',
        'dateValidation',
        'dateRetrait',
        'niveauDifficulte',
        'dureeIndicativeMinutes',
        'explicationPedagogique',
        'objectifsLies',
        'versionDefi',
        'sourceGeneration',
        'ordreDefi',
        'estObligatoire',
        'estCollaboratif',
        'tailleEquipeMax',
        'cleRequiseCode',
    ];

    protected function casts(): array
    {
        return [
            'scoreMinimum' => 'float',
            'dureeIndicativeMinutes' => 'integer',
            'versionDefi' => 'integer',
            'objectifsLies' => 'array',
            'dateGeneration' => 'datetime',
            'dateValidation' => 'datetime',
            'dateRetrait' => 'datetime',
            'contenuConfiguration' => 'array',
            'ordreDefi' => 'integer',
            'estObligatoire' => 'boolean',
            'estCollaboratif' => 'boolean',
            'tailleEquipeMax' => 'integer',
        ];
    }

    public function isValide(): bool
    {
        return $this->statutValidation === self::STATUT_VALIDE;
    }

    public function isRetire(): bool
    {
        return $this->dateRetrait !== null;
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(SalleJeu::class, 'idSalle', 'idSalle');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurValidateur', 'idUtilisateur');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuestionDefi::class, 'idDefi', 'idDefi')->orderBy('ordreQuestionDefi');
    }

    public function indices(): HasMany
    {
        return $this->hasMany(Indice::class, 'idDefi', 'idDefi')->orderBy('ordreIndice');
    }

    public function equipes(): HasMany
    {
        return $this->hasMany(EquipeDefi::class, 'idDefi', 'idDefi');
    }
}
