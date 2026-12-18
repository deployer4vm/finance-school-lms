<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Livewire\Backend;

use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use VmEngine\Synapse\Services\Helper\Breadcrumbs;
use VmEngine\SynAuth\Services\RecaptchaService;

class Settings extends Component
{
    public string $activeTab = 'security';

    public bool $enabled = false;

    public string $version = 'v2';

    public string $siteKey = '';

    public string $secretKey = '';

    public float $v3Threshold = 0.5;

    /** @var array<int, string> */
    public array $pages = [];

    public bool $showSecretKey = false;

    public function mount(RecaptchaService $recaptchaService): void
    {
        // Check permission
        if (! Auth::user()->can('auth.settings.update')) {
            session()->flash('error', __('synauth::recaptcha.messages.no_permission'));
            $this->redirectRoute(backend_route('home.dashboard', nameOnly: true), navigate: true);
        }

        // Load current config
        $config = $recaptchaService->getConfig();
        $this->enabled = $config['enabled'];
        $this->version = $config['version'];
        $this->siteKey = $config['site_key'];
        $this->v3Threshold = $config['v3_threshold'];
        $this->pages = $config['pages'];
        // Don't load secret key for security
    }

    public function save(RecaptchaService $recaptchaService): void
    {
        // Validate
        $this->validate([
            'version' => ['required', 'in:v2,v3'],
            'siteKey' => ['required_if:enabled,true', 'string', 'max:255'],
            'secretKey' => ['nullable', 'string', 'max:255'],
            'v3Threshold' => ['required_if:version,v3', 'numeric', 'min:0', 'max:1'],
            'pages' => ['array'],
            'pages.*' => ['in:login,register'],
        ]);

        try {
            // Update config
            $result = $recaptchaService->updateConfig([
                'enabled' => $this->enabled,
                'version' => $this->version,
                'site_key' => $this->siteKey,
                'secret_key' => $this->secretKey,
                'v3_threshold' => $this->v3Threshold,
                'pages' => $this->pages,
            ]);

            if ($result) {
                $this->dispatch('notify', [
                    'variant' => 'success',
                    'title' => __('synauth::recaptcha.messages.saved_title'),
                    'message' => __('synauth::recaptcha.messages.saved'),
                ]);

                // Clear secret key field after save for security
                $this->secretKey = '';
            } else {
                $this->dispatch('notify', [
                    'variant' => 'danger',
                    'title' => __('synauth::recaptcha.messages.error_title'),
                    'message' => __('synauth::recaptcha.messages.save_failed'),
                ]);
            }
        } catch (Exception $e) {
            $this->dispatch('notify', [
                'variant' => 'danger',
                'title' => __('synauth::recaptcha.messages.error_title'),
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function render(): View
    {
        synav()->setActiveMenu('auth.settings');

        $breadcrumbs = Breadcrumbs::make(
            label: __('auth::menu.be.auth'),
            icon: 'ph ph-user-gear',
        )->add(
            label: __('auth::menu.be.settings'),
            icon: 'ph ph-gear',
        );

        return view('synauth::livewire.backend.settings', [
            'breadcrumbs' => $breadcrumbs,
        ])->title(page_title(__('auth::menu.be.settings')));
    }
}
