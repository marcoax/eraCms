<?php

namespace Tests\Unit\Admin;

use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Domain\Admin\AdminSectionViewModel;
use App\Models\Widget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSectionViewModelTest extends TestCase
{
    #[Test]
    public function the_edit_page_falls_back_to_the_shared_template(): void
    {
        $viewModel = AdminSectionViewModel::edit($this->widgetContext(), new Widget);

        $this->assertSame('admin.edit', $viewModel->template);
    }

    #[Test]
    public function the_edit_page_uses_the_template_the_section_configures(): void
    {
        Config::set('eraCms.admin.list.section.widgets.editTemplate', 'admin.custom-edit');

        $viewModel = AdminSectionViewModel::edit($this->widgetContext(), new Widget);

        $this->assertSame('admin.custom-edit', $viewModel->template);
    }

    #[Test]
    public function the_view_page_falls_back_to_the_shared_template(): void
    {
        $viewModel = AdminSectionViewModel::view($this->widgetContext(), new Widget);

        $this->assertSame('admin.view', $viewModel->template);
    }

    #[Test]
    public function the_view_page_uses_the_template_the_section_configures(): void
    {
        Config::set('eraCms.admin.list.section.widgets.viewTemplate', 'admin.custom-view');

        $viewModel = AdminSectionViewModel::view($this->widgetContext(), new Widget);

        $this->assertSame('admin.custom-view', $viewModel->template);
    }

    #[Test]
    public function the_edit_page_carries_the_record_the_configuration_and_the_locales(): void
    {
        $widget = new Widget;

        $viewModel = AdminSectionViewModel::edit($this->widgetContext(), $widget);

        $this->assertSame($widget, $viewModel->data['article']);
        $this->assertSame('Widget', $viewModel->data['sectionConfig']->modelName());
        $this->assertSame(collect(config('app.locales'))->toJson(), $viewModel->data['locales']);
    }

    private function widgetContext(): AdminSectionContext
    {
        $request = Request::create(admin_resolve_route('/edit/widgets/1'));
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        return AdminSectionContext::fromRoute($request);
    }
}
