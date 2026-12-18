<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use VmEngine\SynFallback\Facades\Fallback;

/**
 * Sets the app and DbLang locale from an enabled locale URL prefix.
 *
 * Registered as Livewire persistent middleware so /livewire/update requests
 * re-apply the locale of the page the component was rendered on.
 */
class SetFallbackLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        [$locale] = Fallback::splitLocale($request->path());

        if ($locale !== null) {
            app()->setLocale($locale);
            app('dblang')->setLanguage($locale);
        }

        return $next($request);
    }
}
