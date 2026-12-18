<?php

declare(strict_types=1);

use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Title('Dashboard')]
class extends Component
{
    public function mount(): void
    {
        synav()->setActiveMenu('home');
    }
};
