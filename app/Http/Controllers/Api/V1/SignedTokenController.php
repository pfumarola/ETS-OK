<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\SignedTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API v1: verifica di un token firmato ({{signed_token}} nei template email).
 *
 * Restituisce i dati attuali del socio a cui il token appartiene. Cosa farne
 * (es. quali stati accettare) lo decide il sistema che chiama.
 */
class SignedTokenController extends Controller
{
    public function verify(Request $request, SignedTokenService $tokens): JsonResponse
    {
        $this->authorize('viewAny', Member::class);

        $data = $request->validate([
            'token' => 'required|string|max:2048',
        ]);

        $result = $tokens->verify($data['token']);

        if (! $result['valid']) {
            return response()->json([
                'valid' => false,
                'reason' => $result['reason'],
            ], 422);
        }

        /** @var Member $member */
        $member = $result['member'];

        return response()->json([
            'valid' => true,
            'issued_at' => $result['issued_at']->toIso8601String(),
            'expires_at' => $result['expires_at']->toIso8601String(),
            'member' => [
                'id' => $member->id,
                'email' => $member->email,
                'nome' => $member->nome,
                'cognome' => $member->cognome,
                'full_name' => $member->full_name,
                'stato' => $member->stato,
            ],
        ]);
    }
}
