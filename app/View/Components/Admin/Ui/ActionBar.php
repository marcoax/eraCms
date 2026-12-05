<?php

namespace App\View\Components\Admin\Ui;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\View\Component;

class ActionBar extends Component
{
    /**
     * Create a new component instance.
     *
     * @return void
     */
    public function __construct(
        public AdminSectionConfig $sectionConfig,
        public string $viewName,
        public Model|string $article,
        public string $model = '',
    ) {}

    /**
     * The edited record's title or name; a record without either is named by the action.
     */
    public function recordName(): string
    {
        return self::nameOf($this->article);
    }

    /**
     * The name recordName() gives a record, for the pages that title it before the action bar renders.
     */
    public static function nameOf(Model|string $article): string
    {
        $name = $article instanceof Model ? ($article->getAttribute('title') ?: $article->getAttribute('name')) : '';

        return (string) ($name ?: trans($article instanceof Model && $article->exists ? 'admin.label.edit' : 'admin.label.new'));
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|string
    {
        return view('components.admin.ui.action-bar');
    }
}
