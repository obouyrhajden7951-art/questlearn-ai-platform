<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DecisionAdmin extends Model
{
    use HasFactory;

    public const TYPE_NOUVELLE_TENTATIVE = 'NOUVELLE_TENTATIVE';
    public const TYPE_DEBLOCAGE = 'DEBLOCAGE';

    protected $table = 'decision_admin';
    protected $primaryKey = 'idDecision';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idNotification',
        'idUtilisateurAdmin',
        'idUtilisateurEtudiant',
        'idSalle',
        'typeDecision',
        'justification',
        'dateDecision',
    ];

    protected function casts(): array
    {
        return [
            'dateDecision' => 'datetime',
        ];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(NotificationAdmin::class, 'idNotification', 'idNotification');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurAdmin', 'idUtilisateur');
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurEtudiant', 'idUtilisateur');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(SalleJeu::class, 'idSalle', 'idSalle');
    }
}
