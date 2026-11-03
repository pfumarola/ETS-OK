<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Etichetta associabile a uno o più soci (es. VGF26, FONDATORI).
 */
class Tag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    /** Salva il nome sempre in maiuscolo. */
    protected function setNameAttribute($value): void
    {
        $this->attributes['name'] = ($value !== null && trim((string) $value) !== '')
            ? strtoupper(trim((string) $value))
            : '';
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'member_tag')->withTimestamps();
    }
}
