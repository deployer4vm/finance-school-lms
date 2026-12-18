<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use VmEngine\Synapse\Services\SearchableImporter;

/**
 * @return array<string, array<string, string>>
 */
function authSearchables(): array
{
    $module = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/module.json'), true);

    return $module['searchables'] ?? [];
}

it('declares the extra auth pages as searchables', function () {
    expect(array_keys(authSearchables()))->toBe(['create_user', 'create_api_user', 'create_role', 'edit_profile']);
});

it('points every searchable at an existing route', function () {
    foreach (authSearchables() as $key => $entry) {
        expect(Route::has(backend_route($entry['route'], nameOnly: true)) || Route::has($entry['route']))
            ->toBeTrue("Searchable [{$key}] route [{$entry['route']}] does not exist");
    }
});

it('has en and id labels for every searchable', function (string $locale) {
    foreach (authSearchables() as $key => $entry) {
        foreach (['name', 'description', 'keywords'] as $field) {
            $translationKey = substr($entry[$field], 2);

            expect(Lang::hasForLocale($translationKey, $locale))
                ->toBeTrue("Missing [{$locale}] translation [{$translationKey}] for searchable [{$key}]");
        }
    }
})->with(['en', 'id']);

it('imports the searchables with their ACLs', function () {
    config(['synapps.nav.backend' => [], 'synapps.modules' => [['id' => 'auth', 'searchables' => authSearchables()]]]);

    $rows = collect((new SearchableImporter)->rows(['en', 'id']))->where('locale', 'id')->keyBy('key');

    expect($rows->keys()->all())->toBe(['auth.create_user', 'auth.create_api_user', 'auth.create_role', 'auth.edit_profile'])
        ->and($rows['auth.create_user']['acl'])->toBe('auth.users.create')
        ->and($rows['auth.create_api_user']['acl'])->toBe('auth.api_users.create')
        ->and($rows['auth.create_role']['acl'])->toBe('auth.roles.create')
        ->and($rows['auth.edit_profile']['acl'])->toBeNull()
        ->and($rows['auth.create_user']['title'])->toBe('Tambah pengguna');
});
