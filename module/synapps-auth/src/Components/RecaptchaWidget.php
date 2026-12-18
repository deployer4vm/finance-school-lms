<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Components;

use Illuminate\View\Component;

class RecaptchaWidget extends Component
{
    public function __construct(
        public string $page,
        public ?string $action = null,
    ) {}

    public function render()
    {
        return view('synauth::components.recaptcha-widget');
    }
}
