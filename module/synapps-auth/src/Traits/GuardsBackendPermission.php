<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

/**
 * Centralizes the "deny with a toast" pattern for backend Livewire
 * components that need a module-level ACL check beyond the blanket
 * BackendAccess middleware (which only checks "does this user have any
 * backend-capable role at all", not "does this user have permission for
 * this specific module").
 *
 * Two flavors, depending on where the check runs:
 *
 * - guardPermission() — for mount() (viewing a page the user navigated
 *   to). Toasts AND redirects to the dashboard, since the user is not
 *   supposed to be looking at this page at all.
 *
 *     if (! $this->guardPermission('client.clients.read')) {
 *         return;
 *     }
 *
 * - guardAction() — for an in-page action (a delete button, a modal
 *   form's save()) triggered from a page the user IS allowed to view.
 *   Toasts only — the user stays exactly where they are, since there's
 *   nowhere more "previous" to send them back to.
 *
 *     if (! $this->guardAction('client.clients.delete')) {
 *         return;
 *     }
 *
 * Both: callers MUST return immediately when the guard returns false, so
 * no query or side effect runs after a denial.
 */
trait GuardsBackendPermission
{
    /**
     * Check a can_access() permission string. On denial, dispatches a
     * toast notification and redirects to the backend dashboard.
     */
    protected function guardPermission(string $permission): bool
    {
        if (can_access($permission)) {
            return true;
        }

        $this->notifyPermissionDenied();

        $this->redirect(backend_route('home.dashboard'), navigate: true);

        return false;
    }

    /**
     * Check a can_access() permission string for an in-page action. On
     * denial, dispatches a toast notification only — no redirect.
     */
    protected function guardAction(string $permission): bool
    {
        if (can_access($permission)) {
            return true;
        }

        $this->notifyPermissionDenied();

        return false;
    }

    private function notifyPermissionDenied(): void
    {
        $this->dispatch(
            'notify',
            variant: 'danger',
            title: __('synauth::auth.permission_denied_title'),
            message: __('synauth::auth.permission_denied'),
        );
    }
}
