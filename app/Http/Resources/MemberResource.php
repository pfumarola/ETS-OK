<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Member
 */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_tessera' => $this->numero_tessera,
            'nome' => $this->nome,
            'cognome' => $this->cognome,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'codice_fiscale' => $this->codice_fiscale,
            'data_nascita' => $this->data_nascita?->toDateString(),
            'data_iscrizione' => $this->data_iscrizione?->toDateString(),
            'stato' => $this->stato,
            'indirizzo' => $this->indirizzo,
            'telefono' => $this->telefono,
            'lingua' => $this->lingua ?? 'it',
            'note' => $this->note,
            'member_type_id' => $this->member_type_id,
            'member_type' => $this->whenLoaded('memberType', fn () => $this->memberType ? [
                'id' => $this->memberType->id,
                'name' => $this->memberType->name,
                'display_name' => $this->memberType->display_name ?? $this->memberType->name,
            ] : null),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
            ])->values()),
            'in_regola_con_quota' => (bool) ($this->in_regola_con_quota ?? false),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
