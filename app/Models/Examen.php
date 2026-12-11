<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examen extends Model
{
    protected $table = 'examen';
    protected $primaryKey = 'idExamen';
    public $timestamps = false;

    public const STATUT_BROUILLON = 'BROUILLON';
    public const STATUT_PUBLIE = 'PUBLIE';
    public const STATUT_DESACTIVE = 'DESACTIVE';

    protected $fillable = [
        'idCours',
        'idGroupe',
        'idAdministrateur',
        'titreExamen',
        'descriptionExamen',
        'dureeMinutes',
        'baremeTotal',
        'statutExamen',
        'dateDebut',
        'dateFin',
        'dateCreationExamen',
        'dateMiseAJour',
    ];

    protected $casts = [
        'idExamen'           => 'integer',
        'idCours'            => 'integer',
        'idGroupe'           => 'integer',
        'idAdministrateur'   => 'integer',
        'dureeMinutes'       => 'integer',
        'baremeTotal'        => 'float',
        'dateDebut'          => 'datetime',
        'dateFin'            => 'datetime',
        'dateCreationExamen' => 'datetime',
        'dateMiseAJour'      => 'datetime',
    ];

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'idCours', 'idCours');
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'idGroupe', 'idGroupe');
    }

    public function administrateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idAdministrateur', 'idUtilisateur');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuestionExamen::class, 'idExamen', 'idExamen')->orderBy('ordreQuestion', 'asc');
    }

    public function soumissions(): HasMany
    {
        return $this->hasMany(SoumissionExamen::class, 'idExamen', 'idExamen');
    }

    public function estPublie(): bool
    {
        return $this->statutExamen === self::STATUT_PUBLIE;
    }

    public function estDisponible(): bool
    {
        if (! $this->estPublie()) {
            return false;
        }

        $now = now();
        if ($this->dateDebut && $now->lt($this->dateDebut)) {
            return false;
        }
        if ($this->dateFin && $now->gt($this->dateFin)) {
            return false;
        }

        return true;
    }
}
