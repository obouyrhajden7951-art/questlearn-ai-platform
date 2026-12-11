<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DifficulteEtudiant extends Model
{
    use HasFactory;

    public const NIVEAU_FAIBLE = 'FAIBLE';
    public const NIVEAU_MOYEN = 'MOYEN';
    public const NIVEAU_ELEVE = 'ELEVE';

    public const STATUT_A_TRAITER = 'A_TRAITER';
    public const STATUT_EN_COURS = 'EN_COURS';
    public const STATUT_SURMONTEE = 'SURMONTEE';

    protected $table = 'difficulte_etudiant';
    protected $primaryKey = 'idDifficulte';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idNotion',
        'descriptionDifficulteEtudiant',
        'niveauDifficulte',
        'nombreOccurrences',
        'datePremiereDetection',
        'dateDerniereDetection',
        'statutDifficulteEtudiant',
    ];

    protected function casts(): array
    {
        return [
            'nombreOccurrences' => 'integer',
            'datePremiereDetection' => 'datetime',
            'dateDerniereDetection' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function notion(): BelongsTo
    {
        return $this->belongsTo(NotionPedagogique::class, 'idNotion', 'idNotion');
    }
}
