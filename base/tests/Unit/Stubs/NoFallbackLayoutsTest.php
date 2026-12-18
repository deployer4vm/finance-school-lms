<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Exception\InvalidOptionException;

$stubViews = __DIR__.'/../../../stubs/synapps/resources/views';

it('ships no synapps fallback layouts', function () use ($stubViews) {
    expect($stubViews.'/components/layouts')->not->toBeDirectory()
        ->and($stubViews.'/layouts')->not->toBeDirectory()
        ->and($stubViews.'/errors')->toBeDirectory();
});

it('references no synapps fallback layout from the stubs or the source', function () {
    $pattern = '/synapps::components\.layouts|x-synapps::layouts|synapps::layouts/';

    foreach (['stubs', 'src'] as $dir) {
        foreach (File::allFiles(__DIR__.'/../../../'.$dir) as $file) {
            // The upgrade-audit rule names the removed layouts on purpose, to flag them in projects.
            if ($file->getFilename() === 'FallbackLayoutRule.php') {
                continue;
            }

            if (str_ends_with($file->getFilename(), '.php')) {
                expect(preg_match($pattern, $file->getContents()))->toBe(0, $file->getRelativePathname());
            }
        }
    }
});

it('no longer offers copy-resources --layouts', function () {
    expect(fn () => $this->artisan('synapps:copy-resources', ['--layouts' => true]))
        ->toThrow(InvalidOptionException::class, 'The "--layouts" option does not exist.');
});
