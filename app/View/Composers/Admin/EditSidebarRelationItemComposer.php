<?php

namespace App\View\Composers\Admin;

use App\eraCms\Admin\Helpers\AdminListActions;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use Illuminate\View\View;

class EditSidebarRelationItemComposer
{
    public function compose(View $view): void
    {
        ['article' => $article, 'relation' => $relation, 'relationConfig' => $config] = $view->getData();
        $section = AdminSectionConfig::forSection($config['model']);
        $canCreate = auth_user('admin')->action('create', $section);
        $view->with([
            'relatedSection' => $section,
            'relatedActions' => new AdminListActions($section),
            'actionQueryKeys' => $section->listQueryStringParameters(),
            'canCreateRelated' => $canCreate,
            'relatedParentKey' => $canCreate ? $article->$relation()->getParentKey() : null,
            'relatedItems' => $article->$relation()->get(),
        ]);
    }
}
