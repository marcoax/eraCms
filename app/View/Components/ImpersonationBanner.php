<?php

namespace App\View\Components;

use App\eraCms\Domain\Admin\Service\Impersonator;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * The one control that returns an operator to their own identity.
 *
 * It sits at the components root because the public site renders it too, and it
 * renders nothing outside an impersonation, so each layout carries one line and
 * no conditional.
 */
class ImpersonationBanner extends Component
{
    public function __construct(protected Impersonator $impersonator) {}

    public function render(): View|Closure|string
    {
        if (! $this->impersonator->isImpersonating()) {
            return '';
        }

        return view('components.impersonation-banner', [
            'impersonatedName' => $this->impersonator->impersonatedName(),
        ]);
    }
}
