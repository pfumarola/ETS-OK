<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Carbon;

/**
 * Token firmati generici per i soci.
 *
 * Il token è opaco per chi lo riceve: contiene id socio, email, data di emissione
 * e scadenza, firmati HMAC-SHA256 con una chiave derivata dall'APP_KEY.
 * Non sa nulla di dove verrà usato (link, app esterne...): lo verifica
 * solo ETS-OK, tramite verify() o l'endpoint API /api/v1/signed-tokens/verify.
 *
 * Formato: base64url(json payload) "." base64url(hmac)
 */
class SignedTokenService
{
    public const REASON_INVALID = 'invalid';

    public const REASON_EXPIRED = 'expired';

    public const REASON_NOT_FOUND = 'not_found';

    public const REASON_EMAIL_CHANGED = 'email_changed';

    /**
     * Scadenza predefinita in giorni: la stessa del link di invito alla domanda di ammissione.
     */
    public static function expiryDays(): int
    {
        return max(1, (int) config('member-invite.expiry_days', 7));
    }

    /**
     * Genera un token per il socio. Richiede un'email: senza email il token non ha senso.
     */
    public function issue(Member $member, ?Carbon $now = null): string
    {
        $email = self::normalizeEmail($member->email);
        if ($email === '') {
            throw new \InvalidArgumentException('Il socio non ha un indirizzo email.');
        }

        $now = $now ?? now();
        $payload = [
            'm' => (int) $member->id,
            'e' => $email,
            'i' => $now->getTimestamp(),
            'x' => $now->copy()->addDays(self::expiryDays())->getTimestamp(),
        ];

        $body = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $body.'.'.self::base64UrlEncode($this->sign($body));
    }

    /**
     * Verifica firma, scadenza e corrispondenza con il socio attuale.
     *
     * @return array{valid: true, member: Member, issued_at: Carbon, expires_at: Carbon}|array{valid: false, reason: string}
     */
    public function verify(string $token, ?Carbon $now = null): array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return self::reject(self::REASON_INVALID);
        }
        [$body, $signature] = $parts;

        $given = self::base64UrlDecode($signature);
        if ($given === null || ! hash_equals($this->sign($body), $given)) {
            return self::reject(self::REASON_INVALID);
        }

        $json = self::base64UrlDecode($body);
        $payload = $json === null ? null : json_decode($json, true);
        if (! is_array($payload)
            || ! is_int($payload['m'] ?? null)
            || ! is_string($payload['e'] ?? null)
            || ! is_int($payload['i'] ?? null)
            || ! is_int($payload['x'] ?? null)) {
            return self::reject(self::REASON_INVALID);
        }

        $now = $now ?? now();
        if ($now->getTimestamp() >= $payload['x']) {
            return self::reject(self::REASON_EXPIRED);
        }

        $member = Member::find($payload['m']);
        if (! $member) {
            return self::reject(self::REASON_NOT_FOUND);
        }

        if (! hash_equals(self::normalizeEmail($member->email), $payload['e'])) {
            return self::reject(self::REASON_EMAIL_CHANGED);
        }

        return [
            'valid' => true,
            'member' => $member,
            'issued_at' => Carbon::createFromTimestamp($payload['i']),
            'expires_at' => Carbon::createFromTimestamp($payload['x']),
        ];
    }

    private function sign(string $body): string
    {
        return hash_hmac('sha256', $body, $this->key(), true);
    }

    /**
     * Chiave dedicata, derivata dall'APP_KEY: nessun segreto nuovo da gestire.
     * Cambiando APP_KEY tutti i token emessi diventano invalidi.
     */
    private function key(): string
    {
        $appKey = (string) config('app.key');
        if (str_starts_with($appKey, 'base64:')) {
            $appKey = (string) base64_decode(substr($appKey, 7), true);
        }
        if ($appKey === '') {
            throw new \RuntimeException('APP_KEY non configurata.');
        }

        return hash_hkdf('sha256', $appKey, 32, 'ets-ok/signed-tokens/v1');
    }

    private static function reject(string $reason): array
    {
        return ['valid' => false, 'reason' => $reason];
    }

    private static function normalizeEmail(?string $email): string
    {
        return mb_strtolower(trim((string) $email));
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): ?string
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            return null;
        }
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
