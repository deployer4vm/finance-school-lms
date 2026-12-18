<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Locale;

/**
 * A country code from the security logs as flag + name in the app's language. Renders nothing
 * for a missing or malformed code.
 */
class Country extends Component
{
    public ?string $flag = null;

    public ?string $name = null;

    public function __construct(public ?string $code = null)
    {
        $code = strtoupper((string) $code);

        if (preg_match('/^[A-Z]{2}$/', $code) !== 1) {
            $this->code = null;

            return;
        }

        $this->code = $code;
        // Regional indicator symbols: "ID" -> 🇮🇩
        $this->flag = mb_chr(0x1F1E6 + ord($code[0]) - 65).mb_chr(0x1F1E6 + ord($code[1]) - 65);
        $this->name = Locale::getDisplayRegion('-'.$code, app()->getLocale()) ?: $code;
    }

    public function render(): View
    {
        return view('synauth::components.country');
    }
}
