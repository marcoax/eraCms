<?php

namespace App\eraCms\Domain\Store\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class LineTotal extends Component
{
    public function __construct(
        public float $fullTotal,
        public float $total,
        public ?string $label = null,
    ) {}

    public function isDiscounted(): bool
    {
        return $this->total < $this->fullTotal;
    }

    public function render(): View
    {
        return view('eracms_store::partials.line_total');
    }
}
