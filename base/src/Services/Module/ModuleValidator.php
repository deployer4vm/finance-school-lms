<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Services\ModuleGenerator\NamespaceResolver;

/** Validates an authored module.json (never the compiled modules.json). */
final class ModuleValidator
{
    /** Keys Builder/Modules.php computes; authors must not set them. */
    private const COMPUTED_KEYS = ['is_package', 'namespaces'];

    public function __construct(
        private readonly SchemaValidator $schemas = new SchemaValidator,
        private readonly NamespaceResolver $resolver = new NamespaceResolver,
    ) {}

    public function validate(string $manifestPath): ModuleReport
    {
        $data = json_decode((string) @file_get_contents($manifestPath), true);
        $fallbackId = basename(dirname($manifestPath));

        if (! is_array($data)) {
            return new ModuleReport($fallbackId, $manifestPath, [['path' => '/', 'message' => 'is not valid JSON']], [], [], false);
        }

        $core = $this->readJson(__DIR__.'/../../../resources/schema/module.v2.schema.json') ?? [];
        $own = $this->readJson(dirname($manifestPath).'/module.schema.json');
        $ownProperties = is_array($own) ? array_keys((array) ($own['properties'] ?? [])) : [];

        $errors = $this->schemas->validate($data, $core);
        array_push($errors, ...$this->idCaseErrors($data));

        if (is_array($own)) {
            array_push($errors, ...$this->schemas->validate(array_intersect_key($data, array_flip($ownProperties)), $own));
        }

        $warnings = [];
        foreach (self::COMPUTED_KEYS as $key) {
            if (array_key_exists($key, $data)) {
                $warnings[] = ['path' => '/'.$key, 'message' => 'is computed by the config builder — remove it'];
            }
        }

        $known = array_merge(array_keys((array) ($core['properties'] ?? [])), $ownProperties, self::COMPUTED_KEYS);
        $notices = [];
        foreach (array_diff(array_keys($data), $known) as $key) {
            $notices[] = ['path' => '/'.$key, 'message' => 'is not declared (describe it in module.schema.json)'];
        }

        [$resourceWarnings, $resourceNotices] = $this->resourceFindings($data);
        array_push($warnings, ...$resourceWarnings);
        array_push($notices, ...$resourceNotices);

        $legacy = ! array_key_exists('contract', $data);
        if ($legacy) {
            $warnings = array_merge($errors, $warnings, [['path' => '/contract', 'message' => 'legacy contract 1 module — add "contract": 2 (php artisan synapps:module:validate --fix)']]);
            $errors = [];
        }

        return new ModuleReport((string) ($data['id'] ?? $fallbackId), $manifestPath, $errors, $warnings, $notices, $legacy);
    }

    /**
     * Resource classes that cannot be autoloaded (warning) or that declare no acl (notice).
     *
     * @param  array<string, mixed>  $data
     * @return array{0: list<array{path: string, message: string}>, 1: list<array{path: string, message: string}>}
     */
    private function resourceFindings(array $data): array
    {
        $warnings = [];
        $notices = [];
        $classes = is_array($data['resources'] ?? null) ? $data['resources'] : [];

        foreach ($classes as $index => $class) {
            if (! is_string($class)) {
                continue;
            }

            if (! class_exists($class)) {
                $warnings[] = ['path' => '/resources/'.$index, 'message' => "class {$class} not found (is the module autoloaded?)"];

                continue;
            }

            if (! is_subclass_of($class, Resource::class)) {
                continue;
            }

            $acl = (new $class)->acl();

            if ($acl === null) {
                $notices[] = ['path' => '/resources/'.$index, 'message' => "{$class} declares no acl() — it is open to everyone who can reach its routes"];
            } elseif (($problem = $this->resourceAclProblem($acl, $data)) !== null) {
                $warnings[] = ['path' => '/resources/'.$index, 'message' => "{$class}: {$problem}"];
            }
        }

        return [$warnings, $notices];
    }

    /**
     * synapps-auth reads permissions from module.json only, so a resource's acl() ("module.feature"
     * or "module.feature.sub") needs the matching "acl" block, or no role can ever be granted it.
     *
     * @param  array<string, mixed>  $data
     */
    private function resourceAclProblem(string $acl, array $data): ?string
    {
        $segments = explode('.', $acl);
        $moduleId = (string) ($data['id'] ?? '');

        if ($segments[0] !== $moduleId || count($segments) < 2 || count($segments) > 3) {
            return "acl() \"{$acl}\" must start with \"{$moduleId}.\" and be module.feature or module.feature.sub";
        }

        $block = $data['acl'][$segments[1]] ?? null;

        if (isset($segments[2])) {
            $block = is_array($block) ? ($block['sub'][$segments[2]] ?? null) : null;
        }

        return is_array($block) ? null : "acl() \"{$acl}\" has no matching block in module.json \"acl\" (synapps-auth reads permissions from there)";
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{path: string, message: string}>
     */
    private function idCaseErrors(array $data): array
    {
        if (! is_string($data['id'] ?? null) || ! is_array($data['id_case'] ?? null)) {
            return [];
        }

        $expected = $this->resolver->generateIdCases($data['id']);
        $errors = [];

        foreach (['snake', 'pascal', 'slug'] as $key) {
            if (isset($data['id_case'][$key]) && $data['id_case'][$key] !== $expected[$key]) {
                $errors[] = ['path' => '/id_case/'.$key, 'message' => "should be {$expected[$key]} for id {$data['id']}"];
            }
        }

        if (isset($data['id_case']['studly']) && ! in_array($data['id_case']['studly'], [$expected['studly'], $expected['pascal']], true)) {
            $errors[] = ['path' => '/id_case/studly', 'message' => "should be {$expected['studly']} (or {$expected['pascal']}) for id {$data['id']}"];
        }

        return $errors;
    }

    /** @return array<string, mixed>|null */
    private function readJson(string $path): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }
}
