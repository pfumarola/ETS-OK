<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fondo extends Model
{
    protected $table = 'fondi';

    protected $fillable = [
        'name',
        'code',
        'description',
        'ordine',
        'attivo',
    ];

    protected function casts(): array
    {
        return [
            'attivo' => 'boolean',
        ];
    }

    public function movimenti(): HasMany
    {
        return $this->hasMany(PrimaNotaEntry::class, 'fondo_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('ordine')->orderBy('name');
    }

    public function scopeAttivi($query)
    {
        return $query->where('attivo', true);
    }
}
