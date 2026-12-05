<?php

namespace App\View\Composers\Admin;

use Illuminate\View\View;

class EditFormComposer
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $view->with('configuredTabs', ($data['editConfiguredTabTriggers'] ?? true) || ($data['editConfiguredTabPanels'] ?? true)
            ? $data['sectionConfig']->tabsFor($data['article'])
            : []);
    }
}
