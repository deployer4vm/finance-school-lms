<?php

use Livewire\Component;
use SynApps\Modules\Academy\Models\Course;

new class extends Component
{
    public function render()
    {
        $layout = theme_service()->resolveThemeLayout('frontend');

        if (! view()->exists($layout)) {
            $layout = 'synapps::components.layouts.layout';
        }

        $courses = Course::query()->inCatalog()->with('publishedVersion')->latest('id')->limit(3)->get();

        return $this->view(['courses' => $courses])->layout($layout);
    }
};
