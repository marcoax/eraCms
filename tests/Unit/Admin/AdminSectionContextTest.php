<?php

namespace Tests\Unit\Admin;

use App\eraCms\Domain\Admin\AdminSectionContext;
use App\Models\Widget;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use UnexpectedValueException;

class AdminSectionContextTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_resolves_a_configured_section_from_the_route(): void
    {
        $context = AdminSectionContext::fromRoute($this->adminRequest('/list/widgets'));

        $this->assertNotNull($context);
        $this->assertSame('widgets', $context->section);
        $this->assertSame('Widget', $context->modelName());
        $this->assertNull($context->modelId);
        $this->assertTrue($context->isList);
    }

    #[Test]
    public function it_resolves_literal_dotted_section_keys_instead_of_nested_config_paths(): void
    {
        config(['eraCms.admin.list.section' => [
            'installer.news' => ['model' => 'News', 'roles' => ['editor']],
            'installer' => ['news' => ['model' => 'AdminUser']],
        ]]);

        $context = AdminSectionContext::forSection('installer.news');

        $this->assertNotNull($context);
        $this->assertSame('installer.news', $context->section);
        $this->assertSame('News', $context->modelName());
        $this->assertSame(['editor'], $context->roles());
        $this->assertNull(AdminSectionContext::forSection('installer'));
    }

    #[Test]
    public function it_marks_only_the_list_route_as_a_list(): void
    {
        $context = AdminSectionContext::fromRoute($this->adminRequest('/edit/widgets/5'));

        $this->assertNotNull($context);
        $this->assertSame('5', $context->modelId);
        $this->assertFalse($context->isList);
    }

    #[Test]
    public function it_returns_null_for_an_unknown_section(): void
    {
        $this->assertNull(AdminSectionContext::fromRoute($this->adminRequest('/list/nonexistent')));
    }

    #[Test]
    public function it_returns_null_when_the_route_carries_no_section(): void
    {
        $this->assertNull(AdminSectionContext::fromRoute($this->adminRequest('/list')));
    }

    #[Test]
    public function it_resolves_the_section_from_the_section_parameter(): void
    {
        $context = AdminSectionContext::fromSectionParameter(Request::create('/suggest', 'GET', ['section' => 'widgets']));

        $this->assertNotNull($context);
        $this->assertSame('widgets', $context->section);
        $this->assertFalse($context->isList);
    }

    #[Test]
    public function it_returns_null_when_the_section_parameter_is_missing_or_unknown(): void
    {
        $this->assertNull(AdminSectionContext::fromSectionParameter(Request::create('/suggest')));
        $this->assertNull(AdminSectionContext::fromSectionParameter(
            Request::create('/suggest', 'GET', ['section' => 'nonexistent'])
        ));
    }

    #[Test]
    public function it_exposes_the_configured_roles_and_model_instance(): void
    {
        $context = AdminSectionContext::fromRoute($this->adminRequest('/list/widgets'));

        $this->assertNotNull($context);
        $this->assertSame(config('eraCms.admin.list.section.widgets.roles'), $context->roles());
        $this->assertInstanceOf(Widget::class, $context->model());
        $this->assertSame(Widget::class, $context->modelClass());
    }

    #[Test]
    public function it_loads_a_section_record_by_id(): void
    {
        $widget = Widget::factory()->create();
        $context = AdminSectionContext::fromRoute($this->adminRequest('/edit/widgets/'.$widget->id));

        $this->assertNotNull($context);
        $this->assertTrue($context->findOrFail($widget->id)->is($widget));
    }

    #[Test]
    public function it_fails_when_the_section_record_does_not_exist(): void
    {
        $context = AdminSectionContext::fromRoute($this->adminRequest('/edit/widgets/404'));

        $this->assertNotNull($context);
        $this->expectException(ModelNotFoundException::class);

        $context->findOrFail(404);
    }

    #[Test]
    public function it_exposes_the_configured_list_query_string_parameters(): void
    {
        $context = AdminSectionContext::fromRoute($this->adminRequest('/list/articles'));

        $this->assertNotNull($context);
        $this->assertSame(
            config('eraCms.admin.list.section.articles.list_query_string_parameters'),
            $context->listQueryStringParameters()
        );
    }

    #[Test]
    public function it_has_no_list_query_string_parameters_when_the_section_configures_none(): void
    {
        $context = AdminSectionContext::fromRoute($this->adminRequest('/list/widgets'));

        $this->assertNotNull($context);
        $this->assertSame([], $context->listQueryStringParameters());
    }

    #[Test]
    public function it_has_no_list_query_string_parameters_when_the_configured_value_is_not_a_list(): void
    {
        Config::set('eraCms.admin.list.section.widgets.list_query_string_parameters', 'title');
        $context = AdminSectionContext::fromRoute($this->adminRequest('/list/widgets'));

        $this->assertNotNull($context);
        $this->assertSame([], $context->listQueryStringParameters());
    }

    #[Test]
    public function it_rejects_an_invalid_roles_configuration(): void
    {
        Config::set('eraCms.admin.list.section.widgets.roles', false);
        $context = AdminSectionContext::fromRoute($this->adminRequest('/list/widgets'));

        $this->assertNotNull($context);
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Invalid roles configuration for admin section [widgets].');

        $context->roles();
    }

    /**
     * Build a request bound to the real admin route matching the given path.
     */
    private function adminRequest(string $path): Request
    {
        $request = Request::create(admin_resolve_route($path));
        $route = Route::getRoutes()->match($request);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
