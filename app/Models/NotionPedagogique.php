<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NotionPedagogique extends Model
{
    use HasFactory;

    protected $table = 'notion_pedagogique';
    protected $primaryKey = 'idNotion';
    public $incrementing = true;
    protected $keyType = 'int';
    public $timestamps = false;

    protected $fillable = [
        'idAnalyse',
        'nomNotion',
        'definition',
        'difficulteEstimee',
    ];

    public function difficultes(): HasMany
    {
        return $this->hasMany(DifficulteEtudiant::class, 'idNotion', 'idNotion');
    }

    public function maitrises(): HasMany
    {
        return $this->hasMany(MaitriseNotion::class, 'idNotion', 'idNotion');
    }
}
