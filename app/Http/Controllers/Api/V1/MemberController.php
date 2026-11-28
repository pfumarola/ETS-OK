<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API v1: elenco soci paginato con filtri e ricerca.
 */
class MemberController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Member::class);

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $query = Member::query()
            ->with(['memberType', 'tags'])
            ->search($request->input('q'))
            ->applyFilters($request);

        $this->applySorting($query, $request, [
            'numero_tessera' => 'numero_tessera',
            'cognome' => fn ($q, $dir) => $q->orderBy('cognome', $dir)->orderBy('nome', $dir),
            'member_type' => function ($q, $dir) {
                $q->leftJoin('member_types', 'members.member_type_id', '=', 'member_types.id')
                    ->orderBy('member_types.name', $dir)
                    ->select('members.*');
            },
            'stato' => 'stato',
            'email' => 'email',
        ], 'cognome', 'asc');

        $members = $query->paginate($perPage)->withQueryString();

        $inRegolaIds = Member::query()
            ->whereIn('id', $members->pluck('id'))
            ->inRegolaConQuota()
            ->pluck('id')
            ->flip();

        $members->getCollection()->transform(function (Member $member) use ($inRegolaIds) {
            $member->in_regola_con_quota = $inRegolaIds->has($member->id);

            return $member;
        });

        return MemberResource::collection($members);
    }
}
