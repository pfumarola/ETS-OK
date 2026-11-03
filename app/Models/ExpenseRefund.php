<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Rimborso spese: beneficiario (member o recipient_name), voci (refund_items), ricevuta, allegati, stato.
 */
class ExpenseRefund extends Model
{
    protected $fillable = ['member_id', 'recipient_name', 'refund_date', 'status', 'total', 'receipt_id'];

    protected $appends = ['beneficiary_display_name'];

    protected function casts(): array
    {
        return [
            'refund_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function refundItems(): HasMany
    {
        return $this->hasMany(RefundItem::class, 'expense_refund_id');
    }

    public function receipt(): MorphOne
    {
        return $this->morphOne(Receipt::class, 'receivable');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function primaNotaEntries(): MorphMany
    {
        return $this->morphMany(PrimaNotaEntry::class, 'entryable');
    }

    /** Nome beneficiario: socio in anagrafica oppure nome inserito a mano. */
    protected function beneficiaryDisplayName(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->member) {
                return trim($this->member->cognome . ' ' . $this->member->nome);
            }

            return trim((string) $this->recipient_name);
        });
    }

    /** Ricalcola total da refundItems. */
    public function recalculateTotal(): void
    {
        $this->update(['total' => $this->refundItems()->sum('amount')]);
    }
}
