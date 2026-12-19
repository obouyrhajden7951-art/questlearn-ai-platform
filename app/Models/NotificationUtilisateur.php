<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationUtilisateur extends Model
{
    public const TYPE_NOUVELLE_INSCRIPTION = 'NOUVELLE_INSCRIPTION';
    public const TYPE_COMPTE_VALIDE = 'COMPTE_VALIDE';
    public const TYPE_COMPTE_REFUSE = 'COMPTE_REFUSE';
    public const TYPE_COMPTE_SUSPENDU = 'COMPTE_SUSPENDU';
    public const TYPE_COMPTE_REACTIVE = 'COMPTE_REACTIVE';
    public const TYPE_INFO = 'INFO';

    protected $table = 'notification_utilisateur';
    protected $primaryKey = 'idNotificationUser';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateurDestinataire',
        'typeNotification',
        'titre',
        'message',
        'donneesJson',
        'estLue',
        'dateCreation',
        'dateLecture',
    ];

    protected function casts(): array
    {
        return [
            'donneesJson' => 'array',
            'estLue' => 'boolean',
            'dateCreation' => 'datetime',
            'dateLecture' => 'datetime',
        ];
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateurDestinataire', 'idUtilisateur');
    }
}
