<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use VmEngine\Synapse\SynapseRouteServiceProvider;

it('skips and logs modules whose directory was removed instead of crashing', function () {
    $base = sys_get_temp_dir().'/synapse-routes-'.uniqid();
    mkdir($base.'/routes', 0777, true);
    mkdir($base.'/live/routes', 0777, true);
    file_put_contents($base.'/routes/web.php', "<?php\n");
    file_put_contents($base.'/live/routes/web.php', "<?php\nRoute::get('/ping', fn () => 'ok')->name('ping');\n");

    app()->setBasePath($base);
    config(['synapse.module_path.general' => ['gone' => $base.'/removed', 'live' => $base.'/live']]);

    Log::shouldReceive('warning')->once()->withArgs(fn (string $m) => str_contains($m, '"gone"'));

    $provider = new SynapseRouteServiceProvider(app());
    (fn () => $this->registerRoutes())->call($provider);

    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('live.ping'))->toBeTrue();
});
