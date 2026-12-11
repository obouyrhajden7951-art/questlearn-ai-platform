<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueActivite extends Model
{
    use HasFactory;

    // Types d'activités (Phase 10)
    public const TYPE_CONNEXION = 'connexion';
    public const TYPE_LECTURE_LECON = 'lecture_lecon';
    public const TYPE_DEBUT_DEFI = 'debut_defi';
    public const TYPE_FIN_DEFI = 'fin_defi';
    public const TYPE_INDICE = 'indice';
    public const TYPE_PASSAGE_SALLE = 'passage_salle';
    public const TYPE_CHAT_IA = 'chat_IA';
    public const TYPE_DECISION_ADMIN = 'decision_admin';
    public const TYPE_TEST_POSITIONNEMENT = 'test_positionnement';

    public const TYPE_VALIDATION_DIAGNOSTIC = 'validation_diagnostic';

    protected $table = 'historique_activite';
    protected $primaryKey = 'idActivite';
    public $timestamps = false;

    protected $fillable = [
        'typeActivite',
        'descriptionActivite',
        'dateActivite',
        'donneesComplementaires',
        'idEtudiant',
        'idAdministrateur',
        'idTentative',
        'idSalle',
    ];

    protected function casts(): array
    {
        return [
            'dateActivite' => 'datetime',
            'donneesComplementaires' => 'array',
        ];
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idEtudiant', 'idUtilisateur');
    }

    public function administrateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idAdministrateur', 'idUtilisateur');
    }

    public function tentative(): BelongsTo
    {
        return $this->belongsTo(Tentative::class, 'idTentative', 'idTentative');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(SalleJeu::class, 'idSalle', 'idSalle');
    }
}
