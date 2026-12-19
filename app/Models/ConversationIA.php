<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConversationIA extends Model
{
    use HasFactory;

    public const TYPE_CHATBOT_COURS = 'CHATBOT_COURS';
    public const TYPE_COMPAGNON_JEU = 'COMPAGNON_JEU';

    protected $table = 'conversation_ia';
    protected $primaryKey = 'idConversation';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idUtilisateur',
        'idChapitre',
        'idSalle',
        'idPersonnage',
        'typeConversation',
        'dateDebutConversationIA',
        'dateFinConversationIA',
    ];

    protected function casts(): array
    {
        return [
            'dateDebutConversationIA' => 'datetime',
            'dateFinConversationIA' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }

    public function personnage(): BelongsTo
    {
        return $this->belongsTo(PersonnageIA::class, 'idPersonnage', 'idPersonnage');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(SalleJeu::class, 'idSalle', 'idSalle');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessageIA::class, 'idConversation', 'idConversation')->orderBy('idMessage', 'asc');
    }

    public function isChatbotCours(): bool
    {
        return $this->typeConversation === self::TYPE_CHATBOT_COURS;
    }

    public function isCompagnonJeu(): bool
    {
        return $this->typeConversation === self::TYPE_COMPAGNON_JEU;
    }

    public function isClosed(): bool
    {
        return $this->dateFinConversationIA !== null;
    }
}
