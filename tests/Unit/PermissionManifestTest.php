<?php

use PermissionKit\Services\PermissionDefinitionResolver;
use PermissionKit\Services\PermissionManifest;
use PermissionKit\Support\PermissionDefinition;

beforeEach(function () {
    $GLOBALS['permissionKitManifestPath'] = sys_get_temp_dir()
        .'/permission-kit-tests/'.uniqid().'/permissions.php';

    $GLOBALS['permissionKitManifest'] = new PermissionManifest(
        $GLOBALS['permissionKitManifestPath'],
        app(PermissionDefinitionResolver::class),
    );
});

afterEach(function () {
    if (is_file($GLOBALS['permissionKitManifestPath'])) {
        unlink($GLOBALS['permissionKitManifestPath']);
    }

    $directory = dirname($GLOBALS['permissionKitManifestPath']);

    if (is_dir($directory)) {
        rmdir($directory);
    }
});

it('groups manifest entries by context resource and method', function () {
    config()->set('permission-kit.contexts.central.prefix', 'central');
    config()->set('permission-kit.contexts.tenant.prefix', null);

    $definitions = collect([
        new PermissionDefinition(
            name: 'central.users.view',
            label: 'View Users',
            description: 'Display users.',
            context: 'central',
            controller: 'UserController',
            method: 'index',
        ),
        new PermissionDefinition(
            name: 'central.users.create',
            label: 'Create Users',
            description: 'Create users.',
            context: 'central',
            controller: 'UserController',
            method: 'store',
        ),
        new PermissionDefinition(
            name: 'analytics.view',
            label: 'View Analytics',
            description: 'Display analytics.',
            context: 'tenant',
            controller: 'AnalyticsController',
            method: 'index',
        ),
        new PermissionDefinition(
            name: 'reports.export',
            label: 'Export Reports',
            description: 'Export reports.',
            context: 'tenant',
            controller: 'ReportController',
            method: 'export',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($definitions);

    $data = $GLOBALS['permissionKitManifest']->load();

    expect(array_keys($data))->toBe(['central', 'tenant'])
        ->and(array_keys($data['central']))->toBe(['users'])
        ->and(array_keys($data['central']['users']))->toBe(['index', 'store'])
        ->and(array_keys($data['tenant']))->toBe(['analytics', 'reports'])
        ->and($data['central']['users']['index']['permission'])
        ->toBe('central.users.view')
        ->and($data['tenant']['analytics']['index']['permission'])
        ->toBe('analytics.view');
});

it('preserves permission names that do not use the context prefix', function () {
    config()->set('permission-kit.contexts.central.prefix', 'central');

    $definitions = collect([
        new PermissionDefinition(
            name: 'custom.dashboard',
            label: 'Dashboard',
            description: 'View dashboard.',
            context: 'central',
            controller: 'DashboardController',
            method: 'index',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($definitions);

    $data = $GLOBALS['permissionKitManifest']->load();

    expect($data['central']['custom']['index']['permission'])
        ->toBe('custom.dashboard');
});

it('writes the manifest using short array syntax', function () {
    $definitions = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'View Users',
            description: 'Display users.',
            context: 'default',
            controller: 'UserController',
            method: 'index',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($definitions);

    $content = file_get_contents($GLOBALS['permissionKitManifestPath']);

    expect($content)
        ->toContain('return [')
        ->not->toContain('array (')
        ->not->toContain('array(');
});

it('writes an empty manifest using short array syntax', function () {
    $GLOBALS['permissionKitManifest']->save(collect());

    expect(file_get_contents($GLOBALS['permissionKitManifestPath']))
        ->toContain('return [];');
});

it('preserves existing labels and descriptions when merging', function () {
    $original = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'Custom Users Label',
            description: 'Custom description.',
            context: 'default',
            controller: 'UserController',
            method: 'index',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($original);

    $updated = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'Generated Label',
            description: 'Generated description.',
            context: 'default',
            controller: 'UserController',
            method: 'index',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($updated);

    $entry = $GLOBALS['permissionKitManifest']->load()['default']['users']['index'];

    expect($entry['label'])->toBe('Custom Users Label')
        ->and($entry['description'])->toBe('Custom description.');
});

it('drops methods no longer present when saving a merged manifest', function () {
    $original = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'View Users',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'index',
        ),
        new PermissionDefinition(
            name: 'users.create',
            label: 'Create Users',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'store',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($original);

    $updated = collect([
        new PermissionDefinition(
            name: 'users.view',
            label: 'View Users',
            description: null,
            context: 'default',
            controller: 'UserController',
            method: 'index',
        ),
    ]);

    $GLOBALS['permissionKitManifest']->save($updated);

    $data = $GLOBALS['permissionKitManifest']->load();

    expect(array_keys($data['default']['users']))->toBe(['index']);
});
