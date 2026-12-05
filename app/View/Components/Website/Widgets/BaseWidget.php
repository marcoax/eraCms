<?php

namespace App\View\Components\Website\Widgets;

use App\Models\Article;
use Illuminate\View\Component;

abstract class BaseWidget extends Component
{
    public $item;

    public $class;

    /**
     * @var null
     */
    public $classCaption;

    /**
     * @var null
     */
    public $color;

    /**
     * @var mixed|string
     */
    public $buttonClass;

    /**
     * BaseWidget constructor.
     *
     * @param  null  $classCaption
     * @param  null  $color
     * @param  null  $buttonClass
     */
    public function __construct(?Article $item, string $class, $classCaption = null, $color = null, $buttonClass = null)
    {
        $this->item = $item;
        $this->class = $class;
        $this->classCaption = $classCaption;
        $this->color = $color;
        $this->buttonClass = $buttonClass;
    }

    public function blocks()
    {
        return $this->item->blocks()->get();
    }
}
