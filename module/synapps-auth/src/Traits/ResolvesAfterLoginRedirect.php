<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Illuminate\Support\Facades\Auth;

trait ResolvesAfterLoginRedirect
{
    /**
     * Resolve post-login redirect route name.
     * Users without backend access are sent to the frontend home route — no error message.
     */
    protected function resolveAfterLoginRoute(): string
    {
        $user = Auth::user();

        if ($user && ! $user->isDev() && ! $user->canAccessBackend()) {
            return config('synapps.auth.routes.after_login_frontend', 'auth.login');
        }

        return backend_route(config('synapps.auth.routes.after_login'), nameOnly: true);
    }

    /**
     * Resolve the URL to redirect to after a successful login, honouring the
     * originally-requested URL (`url.intended` in session, set by the `Authenticate`
     * middleware) before falling back to the default dashboard/frontend route.
     */
    protected function resolveAfterLoginRedirectUrl(): string
    {
        return session()->pull('url.intended') ?? route($this->resolveAfterLoginRoute());
    }
}
