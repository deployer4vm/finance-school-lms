<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

/** Findings for one module.json: errors fail a contract 2 module; warnings never do; notices are -v only. */
final readonly class ModuleReport
{
    /**
     * @param  list<array{path: string, message: string}>  $errors
     * @param  list<array{path: string, message: string}>  $warnings
     * @param  list<array{path: string, message: string}>  $notices
     */
    public function __construct(
        public string $moduleId,
        public string $path,
        public array $errors,
        public array $warnings,
        public array $notices,
        public bool $legacy,
    ) {}

    public function ok(): bool
    {
        return $this->errors === [];
    }
}
