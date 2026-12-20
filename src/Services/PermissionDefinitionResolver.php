<?php

declare(strict_types=1);

namespace PermissionKit\Services;

use Illuminate\Support\Collection;
use PermissionKit\Support\PermissionDefinition;

class PermissionDefinitionResolver
{
    /**
     * Resolve competing definitions using the configured method-map order.
     *
     * Definitions are compared within their context and permission name.
     * Definitions sharing a permission name across different contexts are retained;
     * the sync service handles cross-context deduplication.
     */
    public function resolve(Collection $definitions): Collection
    {
        $methodOrder = array_flip(array_keys(
            config('permission-kit.method_map', [])
        ));

        return $definitions
            ->groupBy('context')
            ->flatMap(fn (Collection $contextDefinitions) => $contextDefinitions
                ->groupBy('name')
                ->map(function (Collection $group) use ($methodOrder): PermissionDefinition {
                    return $group
                        ->sortBy(
                            fn (PermissionDefinition $definition) => $methodOrder[$definition->method] ?? PHP_INT_MAX
                        )
                        ->first();
                })
                ->values()
            )
            ->values();
    }
}
