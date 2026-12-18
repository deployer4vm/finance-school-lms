<?php

declare(strict_types=1);

use Livewire\Attributes\Title;
use Livewire\Component;

new
#[Title('Todos')]
class extends Component
{
    public function render()
    {
        return $this->view()->layout(theme_service()->resolveThemeLayout('frontend'));
    }
};
