<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use VmEngine\SynAuth\Console\Commands\Concerns\RegistersCspDomains;

/**
 * Exercises the RegistersCspDomains trait directly (bypassing the full
 * synauth:config/synauth:install command flow, which also touches
 * auth.json) so this test only asserts on the trait's own behavior against
 * apps.json.
 */
function runEnsureCspDomains(): void
{
    $command = new class extends Command
    {
        use RegistersCspDomains;

        protected $signature = 'test:ensure-csp-domains';

        public function handle(): int
        {
            $this->ensureCspDomains();

            return 0;
        }
    };

    $command->setLaravel(app());
    $command->run(new ArrayInput([]), new NullOutput);
}

beforeEach(function () {
    $this->appsConfigFile = synapps_path('config/apps.json');
    $this->originalAppsConfig = File::exists($this->appsConfigFile)
        ? File::get($this->appsConfigFile)
        : null;

    $config = json_decode($this->originalAppsConfig, true);
    $config['csp'] = [
        'script_src' => ['https://example-cdn.test'],
        'style_src' => [],
        'font_src' => [],
        'img_src' => [],
        'connect_src' => [],
        'frame_src' => [],
        'media_src' => [],
    ];

    File::put($this->appsConfigFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
});

afterEach(function () {
    if ($this->originalAppsConfig === null) {
        File::delete($this->appsConfigFile);
    } else {
        File::put($this->appsConfigFile, $this->originalAppsConfig);
    }
});

it('adds the reCAPTCHA and avatar domains to apps.json csp block without touching existing entries', function () {
    runEnsureCspDomains();

    $config = json_decode(File::get($this->appsConfigFile), true);

    expect($config['csp']['script_src'])->toContain('https://example-cdn.test')
        ->and($config['csp']['script_src'])->toContain('https://www.google.com')
        ->and($config['csp']['script_src'])->toContain('https://www.gstatic.com')
        ->and($config['csp']['frame_src'])->toContain('https://www.google.com')
        ->and($config['csp']['frame_src'])->toContain('https://recaptcha.google.com')
        ->and($config['csp']['img_src'])->toContain('https://ui-avatars.com');
});

it('is idempotent across repeated runs', function () {
    runEnsureCspDomains();
    runEnsureCspDomains();

    $config = json_decode(File::get($this->appsConfigFile), true);

    $countOf = fn (array $haystack, string $needle): int => count(array_filter(
        $haystack,
        fn ($value) => $value === $needle,
    ));

    expect($countOf($config['csp']['script_src'], 'https://www.google.com'))->toBe(1)
        ->and($countOf($config['csp']['frame_src'], 'https://www.google.com'))->toBe(1)
        ->and($countOf($config['csp']['img_src'], 'https://ui-avatars.com'))->toBe(1);
});
