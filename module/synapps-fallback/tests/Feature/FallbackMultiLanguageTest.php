<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use VmEngine\SynFallback\Facades\Fallback;
use VmEngine\SynFallback\Http\Middleware\SetFallbackLocale;
use VmEngine\SynFallback\Models\FallbackRoute;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'app.locale' => 'en',
        'synapps.apps.multi_language' => true,
        'synapps.apps.enabled_languages' => ['en', 'id'],
        'synapps.auth.routes.backend_prefix' => '/apps',
        'synfallback.cache_ttl' => 0,
    ]);

    FallbackRoute::create([
        'slug' => 'about-us',
        'handler' => 'home::welcome',
        'handler_type' => 'view',
        'module' => 'test',
        'is_active' => true,
    ]);
});

describe('FallbackService::splitLocale()', function (): void {
    it('splits an enabled locale prefix from the slug', function (): void {
        expect(Fallback::splitLocale('id/about-us'))->toBe(['id', 'about-us']);
    });

    it('returns an empty slug for a bare locale', function (): void {
        expect(Fallback::splitLocale('/en/'))->toBe(['en', '']);
    });

    it('treats a non-enabled prefix as part of the slug', function (): void {
        expect(Fallback::splitLocale('fr/about-us'))->toBe([null, 'fr/about-us']);
    });

    it('never splits when multi-language is off', function (): void {
        config(['synapps.apps.multi_language' => false]);

        expect(Fallback::splitLocale('id/about-us'))->toBe([null, 'id/about-us']);
    });
});

describe('Fallback::url()', function (): void {
    it('returns a plain url when multi-language is off', function (): void {
        config(['synapps.apps.multi_language' => false]);

        expect(Fallback::url('about-us'))->toBe(url('about-us'));
    });

    it('prefixes the current locale by default', function (): void {
        app()->setLocale('id');

        expect(Fallback::url('/about-us'))->toBe(url('id/about-us'));
    });

    it('prefixes an explicit locale', function (): void {
        app()->setLocale('id');

        expect(Fallback::url('about-us', 'en'))->toBe(url('en/about-us'));
    });
});

describe('Locale from URL prefix', function (): void {
    it('serves a prefixed slug and sets the app and dblang locale', function (): void {
        $this->get('/id/about-us')->assertOk();

        expect(app()->getLocale())->toBe('id')
            ->and(app('dblang')->getLanguage())->toBe('id');
    });

    it('301 redirects an unprefixed registered slug to the default locale, keeping the query string', function (): void {
        $this->get('/about-us?ref=menu')
            ->assertStatus(301)
            ->assertRedirect(url('en/about-us').'?ref=menu');
    });

    it('serves unprefixed instead of redirecting when app.locale is not an enabled language', function (): void {
        config(['app.locale' => 'fr']);

        $this->get('/about-us')->assertOk();
    });

    it('returns 404 for an unprefixed unknown path instead of redirecting', function (): void {
        $this->get('/no-such-page')->assertNotFound();
    });

    it('returns 404 for a prefixed unknown slug', function (): void {
        $this->get('/id/no-such-page')->assertNotFound();
    });

    it('returns 404 for a non-enabled locale prefix', function (): void {
        $this->get('/fr/about-us')->assertNotFound();
    });

    it('never redirects backend paths', function (): void {
        FallbackRoute::create([
            'slug' => 'apps/fallback-ml-probe',
            'handler' => 'home::welcome',
            'handler_type' => 'view',
            'module' => 'test',
            'is_active' => true,
        ]);

        $this->get('/apps/fallback-ml-probe')->assertOk();
    });

    it('caches by the unprefixed slug', function (): void {
        config(['synfallback.cache_ttl' => 60]);

        $this->get('/id/about-us')->assertOk();

        expect(Cache::has('synfallback:slug:about-us'))->toBeTrue();
    });
});

describe('Livewire locale persistence', function (): void {
    it('registers SetFallbackLocale as persistent Livewire middleware', function (): void {
        expect(Livewire::getPersistentMiddleware())->toContain(SetFallbackLocale::class);
    });

    it('attaches SetFallbackLocale to the catch-all route', function (): void {
        $route = app('router')->getRoutes()->getByName('synfallback.dispatch');

        expect($route->gatherMiddleware())->toContain(SetFallbackLocale::class);
    });
});

describe('Multi-language off', function (): void {
    beforeEach(function (): void {
        config(['synapps.apps.multi_language' => false]);
    });

    it('serves unprefixed slugs without redirecting', function (): void {
        $this->get('/about-us')->assertOk();
    });

    it('does not treat a locale segment as a prefix', function (): void {
        $this->get('/en/about-us')->assertNotFound();

        expect(app()->getLocale())->toBe('en');
    });
});

describe('Locale home', function (): void {
    it('serves the site home at a bare locale prefix, in that locale', function (): void {
        Route::middleware('web')->get('/', fn () => 'home:'.app()->getLocale())->name('test.home');

        $this->get('/id')->assertOk()->assertSee('home:id');
        $this->get('/en/')->assertOk()->assertSee('home:en');
    });

    it('redirects the bare root to the default locale, keeping the query string', function (): void {
        Route::middleware('web')->get('/', fn () => 'home:'.app()->getLocale())->name('test.home');

        $this->get('/?ref=ad')->assertStatus(302)->assertRedirect(url('en').'?ref=ad');
    });

    it('serves the bare root directly when multi-language is off', function (): void {
        config(['synapps.apps.multi_language' => false]);
        Route::middleware('web')->get('/', fn () => 'home:'.app()->getLocale())->name('test.home');

        $this->get('/')->assertOk()->assertSee('home:en');
    });

    it('does not redirect the root to a default locale that is not enabled', function (): void {
        config(['app.locale' => 'fr']);
        Route::middleware('web')->get('/', fn () => 'home:'.app()->getLocale())->name('test.home');

        $this->get('/')->assertOk()->assertSee('home:fr');
    });

    it('treats a bare prefix that is not an enabled locale as an ordinary slug', function (): void {
        Route::middleware('web')->get('/', fn () => 'home:'.app()->getLocale())->name('test.home');

        $this->get('/fr')->assertNotFound();
    });
});
