<?php

namespace App\View\Components;

use Illuminate\View\Component;

/** Phosphor icons (MIT licence), copied into resources/icons. Decorative: always keep a text label next to it. */
class Icon extends Component
{
    public function __construct(public string $name, public bool $fill = false) {}

    public function render(): \Closure
    {
        return function (array $data) {
            $svg = file_get_contents(resource_path('icons/'.basename($this->name).($this->fill ? '-fill' : '').'.svg'));
            $class = e($data['attributes']->get('class', 'size-6'));

            return str_replace('<svg ', '<svg aria-hidden="true" focusable="false" class="'.$class.'" ', $svg);
        };
    }
}
