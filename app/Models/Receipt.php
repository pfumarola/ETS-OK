<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * Ricevuta collegata a un incasso (quota o donazione) o a un rimborso spese.
 * type: 'liberale' (quote/donazioni), 'fiscale', 'rimborso' (rimborsi spese).
 */
class Receipt extends Model
{
    protected $fillable = ['member_id', 'recipient_name', 'receivable_type', 'receivable_id', 'number', 'issued_at', 'file_path', 'type'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Incasso (quota o donazione) o ExpenseRefund */
    public function receivable(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function booted(): void
    {
        static::deleting(function (Receipt $receipt) {
            if ($receipt->file_path) {
                Storage::disk('local')->delete($receipt->file_path);
            }
        });
    }
}
