<?php

declare(strict_types=1);

use PermissionKit\Services\PermissionDefinitionResolver;
use PermissionKit\Support\PermissionDefinition;

it('prefers the first configured method when definitions share a permission name', function () {
    config()->set('permission-kit.method_map', [
        'list' => 'view',
        'index' => 'view',
        'show' => 'show',
    ]);

    $definitions = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'Index Users',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'index',
        ),
        new PermissionDefinition(
            name: 'users.view',
            label: 'List Users',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'list',
        ),
    ]);

    $resolved = app(PermissionDefinitionResolver::class)->resolve($definitions);

    expect($resolved)->toHaveCount(1)
        ->and($resolved->first()->method)->toBe('list');
});

it('keeps definitions with the same permission name in different contexts', function () {
    $definitions = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'Central Users',
            description: null,
            context: 'central',
            controller: 'UserController',
            method: 'index',
        ),
        new PermissionDefinition(
            name: 'users.view',
            label: 'Tenant Users',
            description: null,
            context: 'tenant',
            controller: 'UserController',
            method: 'index',
        ),
    ]);

    $resolved = app(PermissionDefinitionResolver::class)->resolve($definitions);

    expect($resolved)->toHaveCount(2)
        ->and($resolved->pluck('context')->all())->toBe(['central', 'tenant']);
});

it('keeps the first definition when no configured method matches', function () {
    config()->set('permission-kit.method_map', [
        'index' => 'view',
    ]);

    $definitions = collect([
        new PermissionDefinition(
            name: 'users.custom',
            label: 'Custom One',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'customOne',
        ),
        new PermissionDefinition(
            name: 'users.custom',
            label: 'Custom Two',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'customTwo',
        ),
    ]);

    $resolved = app(PermissionDefinitionResolver::class)->resolve($definitions);

    expect($resolved)->toHaveCount(1)
        ->and($resolved->first()->method)->toBe('customOne');
});
