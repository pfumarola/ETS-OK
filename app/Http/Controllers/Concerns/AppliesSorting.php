<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait AppliesSorting
{
    /**
     * Apply whitelist-based sorting from request query params.
     *
     * $allowed maps UI field keys to a column string or a closure(Builder $query, string $direction): void
     *
     * @param  array<string, string|\Closure>  $allowed
     * @return array{sort: string, direction: string}
     */
    protected function applySorting(
        Builder $query,
        Request $request,
        array $allowed,
        string $defaultSort,
        string $defaultDirection = 'asc',
        ?string $tieBreakColumn = 'id'
    ): array {
        $defaultDirection = strtolower($defaultDirection) === 'desc' ? 'desc' : 'asc';
        $sort = (string) $request->input('sort', $defaultSort);
        $direction = strtolower((string) $request->input('direction', $defaultDirection)) === 'desc' ? 'desc' : 'asc';

        if (! array_key_exists($sort, $allowed)) {
            $sort = $defaultSort;
            $direction = $defaultDirection;
        }

        $column = $allowed[$sort];

        if ($column instanceof \Closure) {
            $column($query, $direction);
        } else {
            $query->orderBy($column, $direction);
        }

        if ($tieBreakColumn !== null && $sort !== $tieBreakColumn && $sort !== 'id') {
            $table = $query->getModel()->getTable();
            $qualified = str_contains($tieBreakColumn, '.')
                ? $tieBreakColumn
                : "{$table}.{$tieBreakColumn}";
            $query->orderBy($qualified, $direction);
        }

        return [
            'sort' => $sort,
            'direction' => $direction,
        ];
    }
}
