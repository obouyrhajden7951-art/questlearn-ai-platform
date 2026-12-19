<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentaireUtilisateur extends Model
{
    use HasFactory;

    protected $table = 'commentaire_utilisateur';
    protected $primaryKey = 'idCommentaire';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'idUtilisateur',
        'contenu',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'idUtilisateur', 'idUtilisateur');
    }
}
