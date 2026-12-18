<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Components;

use Illuminate\View\Component;

class Drawer extends Component
{
    /** Panel id; the title is `{id}-title`. */
    public string $drawerId;

    public function __construct(
        /** Raw HTML (icon markup is passed in) — never put user input in it. */
        public string $title,
        /** Opens/closes by `open-drawer-{name}` / `close-drawer-{name}`; null = parent's `drawerOpen`. */
        public ?string $name = null,
    ) {
        // Must be identical on every render: Livewire's morph keys elements by id, so a
        // per-render id replaces the panel on each update and re-initialises everything in
        // it (live adv-selects then re-sync and loop requests forever).
        // ponytail: unnamed drawers with the same title share an id; pass `name` to separate them.
        $this->drawerId = 'drawer-'.($name ?? hash('crc32b', $title));
    }

    public function render()
    {
        return view('synapse::components.drawer');
    }
}
