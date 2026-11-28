<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Task condiviso nella dashboard staff (titolo + stato fatto/da fare + ordine).
 */
class DashboardTodo extends Model
{
    protected $fillable = [
        'title',
        'done',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'done' => 'boolean',
            'position' => 'integer',
        ];
    }
}
