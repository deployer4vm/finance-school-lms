<?php

declare(strict_types=1);

use Livewire\Component;
use Livewire\Exceptions\PropertyNotFoundException;
use VmEngine\SynAuth\Traits\HasExtensibleProperties;

it('throws PropertyNotFoundException when setting an undeclared non-extension property', function () {
    $component = new class extends Component
    {
        use HasExtensibleProperties;

        public function render(): string
        {
            return '<div></div>';
        }
    };

    $component->undeclaredProperty = 'value';
})->throws(PropertyNotFoundException::class);
