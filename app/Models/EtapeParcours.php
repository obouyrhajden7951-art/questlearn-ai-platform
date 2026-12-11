<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EtapeParcours extends Model
{
    use HasFactory;

    protected $table = 'etape_parcours';
    protected $primaryKey = 'idEtape';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idParcours',
        'idSalle',
        'ordreEtapeParcours',
    ];

    protected function casts(): array
    {
        return [
            'ordreEtapeParcours' => 'integer',
        ];
    }

    public function parcours(): BelongsTo
    {
        return $this->belongsTo(Parcours::class, 'idParcours', 'idParcours');
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(SalleJeu::class, 'idSalle', 'idSalle');
    }
}
