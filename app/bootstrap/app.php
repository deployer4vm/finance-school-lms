<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $exception, Request $request) {
            $status = $exception->getStatusCode();
            if (! in_array($status, [404, 405], true) || ! $request->isMethod('POST')
                || ! $request->hasHeader('X-Livewire') || ! $request->isJson()
                || ! preg_match('#^livewire-[a-f0-9]{8}/update$#D', $request->path())
                || '/'.$request->path() === app('livewire')->getUpdateUri()) {
                return null;
            }

            $headers = $exception->getHeaders() + [
                'Cache-Control' => 'private, no-store',
                'X-Finance-School-Recovery' => 'reload',
            ];

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Reload the page to continue.'], $status, $headers);
            }

            $referer = $request->headers->get('Referer', '');
            $origin = $request->getSchemeAndHttpHost();
            $reloadUrl = str_starts_with($referer, $origin.'/') ? $referer : route('auth.login');

            return response()->view('livewire-reload', ['reloadUrl' => $reloadUrl], $status, $headers);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
