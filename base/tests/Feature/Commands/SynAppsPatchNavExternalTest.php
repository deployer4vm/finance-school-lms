<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

/** synapps:patch layouts teaches a host's copies of the nav item views the "external" flag. */
beforeEach(function () {
    // A private base path: SynAppsPatchResourcesSplitTest creates and deletes the same
    // directories, and test files run side by side under --parallel.
    $this->originalBasePath = base_path();
    $this->sandbox = sys_get_temp_dir().'/synapse-nav-external-'.bin2hex(random_bytes(6));
    File::ensureDirectoryExists($this->sandbox);
    app()->setBasePath($this->sandbox);

    // The other layouts steps write here too (see SynAppsPatchResourcesSplitTest).
    foreach ([resource_path('css'), resource_path('js'), base_path('synapps/resources/css'), base_path('synapps/resources/js'),
        base_path('synapps/resources/themes/default/css'), base_path('synapps/resources/themes/default/js')] as $dir) {
        File::makeDirectory($dir, 0755, true, true);
    }
    $this->navDir = base_path('synapps/resources/views/components/layouts/nav');
    File::makeDirectory($this->navDir, 0755, true, true);
    $this->stubDir = __DIR__.'/../../fixtures/legacy-nav';
    // What an existing host has: the stub without the two external blocks.
    $this->attrs = "        @if (!empty(\$item['external']))\n            target=\"_blank\" rel=\"noopener\"\n        @else\n            wire:navigate\n        @endif\n";
    $this->icon = "        @if (!empty(\$item['external']))\n            <span class=\"ph ph-arrow-square-out\" aria-hidden=\"true\" :class=\"sidebarToggle ? 'lg:hidden' : ''\"></span>\n            <span class=\"sr-only\">{{ __('(opens in a new tab)') }}</span>\n        @endif\n";
    $this->legacy = fn (string $file): string => str_replace([$this->attrs, $this->icon], ["        wire:navigate\n", ''], (string) file_get_contents($this->stubDir.'/'.$file));
    config(['synapps.apps.themes.active' => 'default']);
});

afterEach(function () {
    File::deleteDirectory($this->navDir);
    File::delete([
        resource_path('css/base.css'), resource_path('css/app.css'), resource_path('css/frontend.css'), resource_path('css/guest.css'), resource_path('css/app.css.bak'),
        resource_path('js/base.js'), resource_path('js/app.js'), resource_path('js/frontend.js'), resource_path('js/guest.js'), resource_path('js/app.js.bak'),
        base_path('synapps/resources/js/synapse-components.js'), base_path('synapps/resources/js/synapps.js'),
        base_path('synapps/resources/css/synapps-base.css'), base_path('synapps/resources/css/synapps-app.css'),
        base_path('synapps/resources/css/synapps-frontend.css'), base_path('synapps/resources/css/synapps-guest.css'),
        base_path('synapps/resources/css/tailwind-ref.css'),
        base_path('synapps/resources/js/synapps-base.js'), base_path('synapps/resources/js/synapps-app.js'),
        base_path('synapps/resources/js/synapps-frontend.js'), base_path('synapps/resources/js/synapps-guest.js'),
        base_path('vite.config.js'), base_path('vite.config.js.bak'),
    ]);

    app()->setBasePath($this->originalBasePath);
    File::deleteDirectory($this->sandbox);
});

it('adds the external attributes and icon to both views and reproduces the stubs exactly', function () {
    foreach (['menu-item.blade.php', 'submenu-item.blade.php'] as $file) {
        File::put($this->navDir.'/'.$file, ($this->legacy)($file));
        expect(File::get($this->navDir.'/'.$file))->not->toContain("\$item['external']");
    }

    $this->artisan('synapps:patch', ['object' => ['layouts']])->assertSuccessful();

    foreach (['menu-item.blade.php', 'submenu-item.blade.php'] as $file) {
        expect(File::get($this->navDir.'/'.$file))->toBe((string) file_get_contents($this->stubDir.'/'.$file));
    }
});

it('is safe to run again', function () {
    File::put($this->navDir.'/submenu-item.blade.php', ($this->legacy)('submenu-item.blade.php'));
    $this->artisan('synapps:patch', ['object' => ['layouts']]);
    $once = File::get($this->navDir.'/submenu-item.blade.php');
    $this->artisan('synapps:patch', ['object' => ['layouts']]);

    expect(File::get($this->navDir.'/submenu-item.blade.php'))->toBe($once)
        ->and(substr_count($once, "\$item['external']"))->toBe(2);
});

it('leaves a view without the anchors alone and says so', function () {
    // Has the badge line (so the badge step skips it) but no wire:navigate line to anchor on.
    $custom = "<li><a href=\"#\">\n    {{ synav()->translate(\$item['name']) }}\n    <x-synapse-nav-badge :item=\"\$item\" />\n</a></li>\n";
    File::put($this->navDir.'/submenu-item.blade.php', $custom);

    $this->artisan('synapps:patch', ['object' => ['layouts']])
        ->expectsOutputToContain('submenu-item.blade.php')
        ->assertSuccessful();

    expect(File::get($this->navDir.'/submenu-item.blade.php'))->toBe($custom);
});
