<?php

namespace App\View\Composers\Admin;

use Illuminate\View\View;

class SideBarActionComposer
{
    public function compose(View $view): void
    {
        ['article' => $article, 'sectionConfig' => $section] = $view->getData();
        $operator = auth_user('admin');
        $view->with([
            'canCopy' => $operator->action('copy', $section) && $article->id != '',
            'canCreate' => $section->actionSetting('create') == 1,
            'canViewList' => $operator->canViewSection($section),
            'canPreview' => $section->actionSetting('preview') == 1 && $article->id != '',
        ]);
    }
}
