<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Anagrafica socio, volontario o collaboratore. user_id opzionale per area self-service.
 */
class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sostituito_da_member_id',
        'member_type_id',
        'numero_tessera',
        'nome',
        'cognome',
        'email',
        'codice_fiscale',
        'data_nascita',
        'data_iscrizione',
        'stato',
        'indirizzo',
        'telefono',
        'lingua',
        'note',
        'domanda_presentata_at',
        'ammissione_decisa_at',
        'ammissione_esito',
        'rigetto_motivo',
        'rigetto_comunicato_at',
        'ricorso_presentato_at',
        'assemblea_esame_data',
        'data_cessazione',
        'cessazione_causa',
        'dimissioni_presentate_at',
        'motivo_esclusione',
        'deceduto_at',
    ];

    /** Lingua predefinita per le comunicazioni (email). */
    protected $attributes = [
        'lingua' => 'it',
    ];

    /** Lingue supportate per le comunicazioni al socio. */
    public const LINGUE = [
        'it' => 'Italiano',
        'en' => 'Inglese',
    ];

    /** Salva la lingua solo se supportata, altrimenti italiano. */
    protected function setLinguaAttribute($value): void
    {
        $this->attributes['lingua'] = array_key_exists((string) $value, self::LINGUE) ? (string) $value : 'it';
    }

    /** Salva il codice fiscale sempre in maiuscolo. */
    protected function setCodiceFiscaleAttribute($value): void
    {
        $this->attributes['codice_fiscale'] = ($value !== null && trim((string) $value) !== '')
            ? strtoupper(trim((string) $value))
            : null;
    }

    protected function casts(): array
    {
        return [
            'numero_tessera' => 'integer',
            'data_nascita' => 'date',
            'data_iscrizione' => 'date',
            'domanda_presentata_at' => 'date',
            'ammissione_decisa_at' => 'date',
            'rigetto_comunicato_at' => 'date',
            'ricorso_presentato_at' => 'date',
            'assemblea_esame_data' => 'date',
            'data_cessazione' => 'date',
            'dimissioni_presentate_at' => 'date',
            'deceduto_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberType(): BelongsTo
    {
        return $this->belongsTo(MemberType::class, 'member_type_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'member_tag')->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'member_id');
    }

    public function incassi(): HasMany
    {
        return $this->hasMany(Incasso::class, 'member_id');
    }

    public function expenseRefunds(): HasMany
    {
        return $this->hasMany(ExpenseRefund::class, 'member_id');
    }

    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'member_id');
    }

    public function incarichi(): HasMany
    {
        return $this->hasMany(Incarico::class, 'member_id');
    }

    /** Nome completo */
    public function getFullNameAttribute(): string
    {
        return trim("{$this->nome} {$this->cognome}");
    }

    /**
     * Applica il vincolo di validità quota (anno solare o 365 giorni dal pagamento).
     */
    protected static function applyQuotaValidityConstraint(Builder $q): void
    {
        $q->where('type', 'quota');
        if (Settings::get('quota_validita_365_giorni', false)) {
            $q->where('paid_at', '>=', now()->subDays(365)->startOfDay());
        } else {
            $q->whereYear('paid_at', now()->year);
        }
    }

    /** Verifica se il socio è in regola con la quota sociale (basato sui pagamenti). */
    public function isInRegolaConQuota(): bool
    {
        return $this->incassi()
            ->where(function (Builder $q) {
                static::applyQuotaValidityConstraint($q);
            })
            ->exists();
    }

    /** Scope: soci in regola con la quota. */
    public function scopeInRegolaConQuota(Builder $query): Builder
    {
        return $query->whereHas('incassi', function (Builder $q) {
            static::applyQuotaValidityConstraint($q);
        });
    }

    /** Scope: soci non in regola con la quota. */
    public function scopeNonInRegolaConQuota(Builder $query): Builder
    {
        return $query->whereDoesntHave('incassi', function (Builder $q) {
            static::applyQuotaValidityConstraint($q);
        });
    }

    /** Scope: esclude stati di cessazione (per dashboard/libro soci). */
    public function scopeNonCessati(Builder $query): Builder
    {
        return $query->whereNotIn('stato', ['decesso', 'dimesso', 'escluso', 'moroso', 'rigettato', 'cessato']);
    }

    /**
     * Ricerca multi-campo (nome, cognome, email, CF, telefono, indirizzo, note).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $qry) use ($term) {
            $like = "%{$term}%";
            $qry->where('nome', 'like', $like)
                ->orWhere('cognome', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('codice_fiscale', 'like', $like)
                ->orWhere('telefono', 'like', $like)
                ->orWhere('indirizzo', 'like', $like)
                ->orWhere('note', 'like', $like);
        });
    }

    /**
     * Filtri lista soci: stato, member_type_id, tag_id, in_regola (1/0).
     *
     * @param  array<string, mixed>|\Illuminate\Http\Request  $filters
     */
    public function scopeApplyFilters(Builder $query, array|\Illuminate\Http\Request $filters): Builder
    {
        $filters = $filters instanceof \Illuminate\Http\Request
            ? $filters->only(['stato', 'member_type_id', 'tag_id', 'in_regola'])
            : $filters;

        if (! empty($filters['stato'])) {
            $query->where('stato', $filters['stato']);
        }
        if (! empty($filters['member_type_id'])) {
            $query->where('member_type_id', $filters['member_type_id']);
        }
        if (! empty($filters['tag_id'])) {
            $query->whereHas('tags', fn (Builder $q) => $q->where('tags.id', $filters['tag_id']));
        }
        if (isset($filters['in_regola']) && $filters['in_regola'] !== '' && $filters['in_regola'] !== null) {
            if ((string) $filters['in_regola'] === '1') {
                $query->inRegolaConQuota();
            } elseif ((string) $filters['in_regola'] === '0') {
                $query->nonInRegolaConQuota();
            }
        }

        return $query;
    }

    // --- Parte B: ammissione ---
    public function isAspirante(): bool
    {
        return $this->stato === 'aspirante';
    }

    public function isRigettato(): bool
    {
        return $this->stato === 'rigettato' || $this->ammissione_esito === 'rigettata';
    }

    public function isInRicorso(): bool
    {
        return $this->stato === 'in_ricorso' || ($this->ammissione_esito === 'rigettata' && $this->ricorso_presentato_at !== null);
    }

    public function scadenzaComunicazioneRigetto(): ?\Carbon\Carbon
    {
        if (! $this->ammissione_decisa_at) {
            return null;
        }
        return $this->ammissione_decisa_at->copy()->addDays(60);
    }

    public function scadenzaRicorso(): ?\Carbon\Carbon
    {
        if (! $this->rigetto_comunicato_at) {
            return null;
        }
        return $this->rigetto_comunicato_at->copy()->addDays(60);
    }

    // --- Parte C: perdita qualità socio ---
    public function hasPersoQualita(): bool
    {
        return in_array($this->stato, ['decesso', 'dimesso', 'escluso', 'moroso'], true);
    }

    public function isDimesso(): bool
    {
        return $this->stato === 'dimesso';
    }

    public function isEscluso(): bool
    {
        return $this->stato === 'escluso';
    }

    public function isDeceduto(): bool
    {
        return $this->stato === 'decesso';
    }

    public function isMoroso(): bool
    {
        return $this->stato === 'moroso';
    }
}
