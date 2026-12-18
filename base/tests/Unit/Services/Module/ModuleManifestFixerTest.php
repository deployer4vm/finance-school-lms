<?php

declare(strict_types=1);

use VmEngine\Synapse\Services\Module\ModuleManifestFixer;

$fix = fn (string $json): string => (new ModuleManifestFixer)->fix($json);

it('adds the contract key as the first member with the file indentation', function () use ($fix) {
    $out = $fix("{\n  \"id\": \"demo\",\n  \"name\": \"Demo\"\n}\n");

    expect($out)->toStartWith("{\n  \"contract\": 2,\n  \"id\": \"demo\"")
        ->and(json_decode($out, true)['contract'])->toBe(2);
});

it('leaves a file that already has a contract unchanged', function () use ($fix) {
    $json = "{\n    \"contract\": 2,\n    \"id\": \"demo\"\n}\n";

    expect($fix($json))->toBe($json);
});

it('removes is_package from the middle of the file', function () use ($fix) {
    $out = $fix("{\n    \"id\": \"demo\",\n    \"is_package\": true,\n    \"name\": \"Demo\"\n}\n");

    expect($out)->not->toContain('is_package')->and(json_decode($out, true))->toHaveKeys(['contract', 'id', 'name']);
});

it('removes is_package when it is the last member', function () use ($fix) {
    $out = $fix("{\n    \"id\": \"demo\",\n    \"is_package\": 1\n}\n");

    expect($out)->not->toContain('is_package')->and(json_decode($out, true))->toHaveKeys(['contract', 'id']);
});

it('returns the original text when the result would not be valid JSON', function () use ($fix) {
    expect($fix('not json'))->toBe('not json');
});

it('addContract leaves is_package alone and removeIsPackage does not add a contract', function () {
    $fixer = new ModuleManifestFixer;
    $json = "{\n    \"id\": \"demo\",\n    \"is_package\": true\n}\n";

    expect($fixer->addContract($json))->toContain('"contract": 2')->toContain('is_package')
        ->and($fixer->removeIsPackage($json))->not->toContain('is_package')->not->toContain('contract');
});
