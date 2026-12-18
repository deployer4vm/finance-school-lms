<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

/**
 * Validates decoded JSON against the small JSON Schema subset module manifests need:
 * type, enum, pattern, minLength, minimum, required, properties, additionalProperties
 * (false or a schema) and items. Errors carry a JSON-pointer path.
 */
final class SchemaValidator
{
    /**
     * @param  array<string, mixed>  $schema
     * @return list<array{path: string, message: string}>
     */
    public function validate(mixed $data, array $schema, string $path = ''): array
    {
        $types = array_values(array_filter((array) ($schema['type'] ?? []), 'is_string'));

        if ($types !== [] && ! $this->matchesAnyType($data, $types)) {
            return [$this->error($path, 'must be of type '.implode('|', $types).', '.get_debug_type($data).' given')];
        }

        $errors = [];

        if (isset($schema['enum']) && ! in_array($data, $schema['enum'], true)) {
            $errors[] = $this->error($path, 'must be one of: '.implode(', ', array_map('json_encode', $schema['enum'])));
        }

        if (is_string($data)) {
            if (isset($schema['minLength']) && mb_strlen($data) < $schema['minLength']) {
                $errors[] = $this->error($path, "must be at least {$schema['minLength']} characters");
            }

            // A control character as the delimiter, so a pattern can contain any printable character (a slash included).
            if (isset($schema['pattern']) && preg_match("\x01".$schema['pattern']."\x01", $data) !== 1) {
                $errors[] = $this->error($path, "must match pattern {$schema['pattern']}");
            }
        }

        if ((is_int($data) || is_float($data)) && isset($schema['minimum']) && $data < $schema['minimum']) {
            $errors[] = $this->error($path, "must be at least {$schema['minimum']}");
        }

        if (is_array($data) && $this->isObject($data)) {
            array_push($errors, ...$this->validateObject($data, $schema, $path));
        } elseif (is_array($data) && isset($schema['items'])) {
            foreach ($data as $index => $item) {
                array_push($errors, ...$this->validate($item, $schema['items'], $path.'/'.$index));
            }
        }

        return $errors;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @param  array<string, mixed>  $schema
     * @return list<array{path: string, message: string}>
     */
    private function validateObject(array $data, array $schema, string $path): array
    {
        $errors = [];

        foreach ((array) ($schema['required'] ?? []) as $key) {
            if (! array_key_exists($key, $data)) {
                $errors[] = $this->error($path.'/'.$key, 'is required');
            }
        }

        $properties = (array) ($schema['properties'] ?? []);
        $additional = $schema['additionalProperties'] ?? true;

        foreach ($data as $key => $value) {
            $child = $path.'/'.$key;

            if (isset($properties[$key])) {
                array_push($errors, ...$this->validate($value, $properties[$key], $child));
            } elseif ($additional === false) {
                $errors[] = $this->error($child, 'is not allowed');
            } elseif (is_array($additional)) {
                array_push($errors, ...$this->validate($value, $additional, $child));
            }
        }

        return $errors;
    }

    /** @param  list<string>  $types */
    private function matchesAnyType(mixed $data, array $types): bool
    {
        foreach ($types as $type) {
            if (match ($type) {
                'string' => is_string($data),
                'integer' => is_int($data),
                'number' => is_int($data) || is_float($data),
                'boolean' => is_bool($data),
                'null' => $data === null,
                'array' => is_array($data) && array_is_list($data),
                'object' => is_array($data) && $this->isObject($data),
                default => false,
            }) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<array-key, mixed>  $data */
    private function isObject(array $data): bool
    {
        return $data === [] || ! array_is_list($data);
    }

    /** @return array{path: string, message: string} */
    private function error(string $path, string $message): array
    {
        return ['path' => $path === '' ? '/' : $path, 'message' => $message];
    }
}
