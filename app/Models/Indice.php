<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Indice extends Model
{
    use HasFactory;

    protected $table = 'indice';
    protected $primaryKey = 'idIndice';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idDefi',
        'contenuIndice',
        'ordreIndice',
    ];

    protected function casts(): array
    {
        return [
            'ordreIndice' => 'integer',
        ];
    }

    public function defi(): BelongsTo
    {
        return $this->belongsTo(Defi::class, 'idDefi', 'idDefi');
    }
}
