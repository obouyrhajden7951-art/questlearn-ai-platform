<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class NotificationAdmin extends Model
{
    use HasFactory;

    public const STATUT_NON_LUE = 'NON_LUE';
    public const STATUT_LUE = 'LUE';
    public const STATUT_TRAITEE = 'TRAITEE';

    protected $table = 'notification_admin';
    protected $primaryKey = 'idNotification';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateurEtudiant',
        'idDefi',
        'idUtilisateurAdminDestinataire',
        'message',
        'dateCreationNotificationAdmin',
        'statutNotificationAdmin',
    ];

    protected function casts(): array
    {
        return [
            'dateCreationNotificationAdmin' => 'datetime',
        ];
    }

    public function etudiant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurEtudiant', 'idUtilisateur');
    }

    public function defi(): BelongsTo
    {
        return $this->belongsTo(Defi::class, 'idDefi', 'idDefi');
    }

    public function adminDestinataire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurAdminDestinataire', 'idUtilisateur');
    }

    public function decision(): HasOne
    {
        return $this->hasOne(DecisionAdmin::class, 'idNotification', 'idNotification');
    }
}
