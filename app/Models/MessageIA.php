<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageIA extends Model
{
    use HasFactory;

    public const ROLE_ETUDIANT = 'ETUDIANT';
    public const ROLE_IA = 'IA';

    protected $table = 'message_ia';
    protected $primaryKey = 'idMessage';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idConversation',
        'roleMessage',
        'contenuMessageIA',
        'dateEnvoi',
    ];

    protected function casts(): array
    {
        return [
            'dateEnvoi' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ConversationIA::class, 'idConversation', 'idConversation');
    }
}
