<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

/** One planned step: type is install | upgrade | downgrade | none. */
final readonly class ModuleAction
{
    public function __construct(
        public string $id,
        public string $type,
        public ?string $from,
        public string $to,
        public ?string $lifecycle,
    ) {}
}
