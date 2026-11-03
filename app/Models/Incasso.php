<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Incasso (quota associativa o donazione). Unica entità per tutti gli incassi.
 */
class Incasso extends Model
{
    public const TYPE_QUOTA = 'quota';
    public const TYPE_DONAZIONE = 'donazione';
    public const TYPE_ALTRO = 'altro';

    protected $table = 'incassi';

    protected $fillable = [
        'member_id',
        'donor_name',
        'subscription_id',
        'amount',
        'paid_at',
        'conto_id',
        'description',
        'receipt_text_override',
        'receipt_issued_at',
        'genera_prima_nota',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'receipt_issued_at' => 'datetime',
            'amount' => 'decimal:2',
            'genera_prima_nota' => 'boolean',
            'type' => 'string',
        ];
    }

    public function scopeQuota($query)
    {
        return $query->where('type', self::TYPE_QUOTA);
    }

    public function scopeDonazione($query)
    {
        return $query->where('type', self::TYPE_DONAZIONE);
    }

    public function primaNotaEntry(): MorphOne
    {
        return $this->morphOne(PrimaNotaEntry::class, 'entryable');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function conto(): BelongsTo
    {
        return $this->belongsTo(Conto::class);
    }

    public function receipt(): MorphOne
    {
        return $this->morphOne(Receipt::class, 'receivable');
    }

    /**
     * Eliminabile solo se generico (altro) e relativo all'anno corrente.
     */
    public function canBeDeleted(): bool
    {
        if ($this->type !== self::TYPE_ALTRO || ! $this->paid_at) {
            return false;
        }

        return (int) $this->paid_at->format('Y') === (int) date('Y');
    }
}
