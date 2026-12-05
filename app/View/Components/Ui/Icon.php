<?php

namespace App\View\Components\Ui;

use App\eraCms\Tools\IconSet;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Renders an icon for the icon set of the current surface, admin or website.
 *
 * A comma separated name builds a stacked FontAwesome icon; the other sets use
 * the first name only. The FontAwesome `variant` (solid, regular, brands) styles
 * a single icon and the foreground of a stacked one: the background glyph is a
 * shape and stays solid.
 */
class Icon extends Component
{
    /**
     * Sets that render a single name and ignore the stacked syntax.
     *
     * @var list<string>
     */
    private const SINGLE_NAME_SETS = ['fontello', 'mi', 'mdi'];

    /** @var list<string> */
    public array $names;

    public string $iconSet;

    public bool $stacked;

    public string $variantClass;

    public function __construct(string $name, ?string $set = null, string $variant = 'solid')
    {
        $names = array_filter(array_map('trim', explode(',', $name)), static fn (string $icon): bool => $icon !== '');

        $this->names = array_values($names) ?: [''];
        $this->iconSet = $set ?: app(IconSet::class)->current();
        $this->variantClass = 'fa-'.$variant;
        $this->stacked = count($this->names) > 1
            && ! in_array($this->iconSet, self::SINGLE_NAME_SETS, true);
    }

    public function render(): View
    {
        return view('components.ui.icon');
    }
}
