<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynFallback\Facades\Fallback;

/**
 * With multi-language on, the bare root ("/") redirects to the default-locale
 * home ("/en"), which FallbackRoutingMiddleware serves via the "/" route.
 *
 * Pushed onto the `web` group; acts only on GET/HEAD "/". A 302 (not 301) so
 * browsers don't cache a root redirect that would break if multi-language is
 * turned off again.
 */
class RedirectRootToDefaultLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = (string) config('app.locale');

        // Same guard as FallbackRoutingMiddleware: never redirect to a locale
        // prefix that isn't enabled (the target would 404).
        if ($request->path() === '/'
            && $request->isMethodSafe()
            && Fallback::isMultiLanguage()
            && in_array($defaultLocale, (array) config('synapps.apps.enabled_languages', []), true)
        ) {
            $query = $request->getQueryString();

            return redirect()->to(Fallback::url('', $defaultLocale).($query ? '?'.$query : ''), 302);
        }

        return $next($request);
    }
}
