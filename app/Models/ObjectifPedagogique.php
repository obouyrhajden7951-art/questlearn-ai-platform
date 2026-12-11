<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObjectifPedagogique extends Model
{
    use HasFactory;

    protected $table = 'objectif_pedagogique';
    protected $primaryKey = 'idObjectif';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idChapitre',
        'libelle',
        'descriptionObjectifPedagogique',
    ];

    public function chapitre(): BelongsTo
    {
        return $this->belongsTo(Chapitre::class, 'idChapitre', 'idChapitre');
    }
}
