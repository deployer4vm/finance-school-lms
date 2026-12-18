<?php

declare(strict_types=1);

use VmEngine\Synapse\Services\Module\SchemaValidator;

$check = fn (mixed $data, array $schema): array => (new SchemaValidator)->validate($data, $schema);

it('accepts data that matches the schema', function () use ($check) {
    $schema = ['type' => 'object', 'required' => ['id'], 'properties' => ['id' => ['type' => 'string']]];

    expect($check(['id' => 'pm'], $schema))->toBe([]);
});

it('reports a missing required key at its pointer', function () use ($check) {
    expect($check([], ['type' => 'object', 'required' => ['id']]))
        ->toBe([['path' => '/id', 'message' => 'is required']]);
});

it('reports a wrong type', function () use ($check) {
    expect($check(['id' => 5], ['type' => 'object', 'properties' => ['id' => ['type' => 'string']]]))
        ->toBe([['path' => '/id', 'message' => 'must be of type string, int given']]);
});

it('walks nested objects with JSON pointers', function () use ($check) {
    $schema = ['type' => 'object', 'properties' => ['id_case' => ['type' => 'object', 'required' => ['pascal']]]];

    expect($check(['id_case' => []], $schema))->toBe([['path' => '/id_case/pascal', 'message' => 'is required']]);
});

it('checks pattern, minLength, minimum and enum', function () use ($check) {
    $schema = ['type' => 'object', 'properties' => [
        'v' => ['type' => 'string', 'pattern' => '^\d+\.\d+\.\d+$'],
        'n' => ['type' => 'string', 'minLength' => 2],
        'p' => ['type' => 'integer', 'minimum' => 0],
        'c' => ['type' => 'integer', 'enum' => [2]],
    ]];

    $paths = array_column($check(['v' => 'x', 'n' => 'a', 'p' => -1, 'c' => 3], $schema), 'path');

    expect($paths)->toBe(['/v', '/n', '/p', '/c']);
});

it('treats an empty array as an empty object', function () use ($check) {
    expect($check(['nav' => []], ['type' => 'object', 'properties' => ['nav' => ['type' => 'object']]]))->toBe([]);
});

it('rejects extra keys only when additionalProperties is false', function () use ($check) {
    $schema = ['type' => 'object', 'properties' => ['a' => ['type' => 'string']], 'additionalProperties' => false];

    expect($check(['a' => 'x', 'b' => 1], $schema))->toBe([['path' => '/b', 'message' => 'is not allowed']])
        ->and($check(['a' => 'x', 'b' => 1], ['type' => 'object']))->toBe([]);
});

it('validates additionalProperties schemas and array items', function () use ($check) {
    $map = ['type' => 'object', 'additionalProperties' => ['type' => 'string']];
    $list = ['type' => 'array', 'items' => ['type' => 'integer']];

    expect($check(['fm' => 2], $map))->toBe([['path' => '/fm', 'message' => 'must be of type string, int given']])
        ->and($check([1, 'x'], $list))->toBe([['path' => '/1', 'message' => 'must be of type integer, string given']]);
});

it('accepts patterns that contain a slash, escaped or not', function () use ($check) {
    $plain = ['type' => 'string', 'pattern' => '^a/b$'];
    $escaped = ['type' => 'string', 'pattern' => '^a\/b$'];

    expect($check('a/b', $plain))->toBe([])
        ->and($check('a/b', $escaped))->toBe([])
        ->and($check('a-b', $plain))->toBe([['path' => '/', 'message' => 'must match pattern ^a/b$']]);
});
