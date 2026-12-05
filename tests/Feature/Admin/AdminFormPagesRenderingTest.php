<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Category;
use App\Models\Example;
use App\Models\Product;
use App\Models\Role;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class AdminFormPagesRenderingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['eraCms.admin.list.section.examples.roles' => ['su', 'admin']]);
    }

    use SettingsHelper;

    #[Test]
    #[TestWith(['examples', Example::class, false])]
    #[TestWith(['examples', Example::class, true])]
    #[TestWith(['articles', Article::class, false])]
    #[TestWith(['articles', Article::class, true])]
    #[TestWith(['products', Product::class, false])]
    #[TestWith(['products', Product::class, true])]
    public function full_forms_keep_all_locales_and_save_controls_inside_the_posted_form(string $section, string $modelClass, bool $editing): void
    {
        $this->signInAsAdmin();
        $this->setSeoSuggestionSetting('1');
        config(['app.locales' => ['en' => 'English', 'it' => 'Italiano']]);
        $parameters = ['section' => $section, 'seo_locale' => 'it', 'title' => 'List filter'];
        if ($editing) {
            $parameters['id'] = $modelClass::factory()->create()->id;
        }
        $response = $this->get(route($editing ? 'admin_edit' : 'admin_create', $parameters));
        $response->assertOk()->assertSee('model-value="it"', false)->assertSee(':seo-statuses=', false);
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML($response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new DOMXPath($document);
        $forms = $xpath->query('//form[@id="edit-form"]');
        $this->assertCount(1, $forms);
        $this->assertSame('POST', $forms->item(0)->getAttribute('method'));
        $expectedAction = $section === 'products' ? '' : ma_get_admin_section_url($editing ? '/edit' : '/create', $section, id: $parameters['id'] ?? '');
        $this->assertSame($expectedAction, $forms->item(0)->getAttribute('action'));
        foreach (['title', 'title_it', 'seo_title', 'seo_title_it', 'seo_description', 'seo_description_it', '_token'] as $field) {
            $this->assertGreaterThan(0, $xpath->query('//form[@id="edit-form"]//*[@name="'.$field.'"]')->length, $section.': '.$field);
        }
        foreach (['content_tab', 'seo_tab'] as $tab) {
            $this->assertCount(1, $xpath->query('//form[@id="edit-form"]//tabs-content[@value="'.$tab.'" and @force-mount]'));
        }
        $this->assertCount(1, $xpath->query('//form[@id="edit-form"]//*[@id="edit-form-buttons"]//button[@type="submit"]'));
        $this->assertCount(1, $xpath->query('//*[@id="right-sidebar"]'));
        $response->assertSee(ma_get_admin_section_url('/list', $section, ['title' => 'List filter']), false);
    }

    #[Test]
    #[TestWith(['examples', Example::class])]
    #[TestWith(['articles', Article::class])]
    #[TestWith(['products', Product::class])]
    public function saving_a_full_form_preserves_the_unselected_locales_fields(string $section, string $modelClass): void
    {
        $this->signInAsAdmin();
        $model = $modelClass::factory()->create();
        $required = match ($section) {
            'examples' => ['article_2_id' => Article::factory()->create()->id, 'sort' => 1, 'date_start' => '04-03-2026', 'date_end' => '05-03-2026'],
            'products' => ['category_id' => Category::factory()->create()->id, 'price' => 20, 'quantity' => 10, 'quantity_step' => 1, 'min_quantity' => 1],
            default => [],
        };
        $this->post(route('admin_update', ['section' => $section, 'id' => $model->id, 'seo_locale' => 'en']), [
            ...$required,
            'title' => 'English updated', 'title_it' => 'Italian updated',
            'seo_title' => 'English SEO', 'seo_title_it' => 'Italian SEO',
            'seo_description' => 'English description', 'seo_description_it' => 'Italian description',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $model->refresh();
        $this->assertSame('English updated', $model->translate('en')->title);
        $this->assertSame('Italian updated', $model->translate('it')->title);
        $this->assertSame('Italian SEO', $model->translate('it')->seo_title);
        $this->assertSame('Italian description', $model->translate('it')->seo_description);
    }

    #[Test]
    public function model_specific_tabs_and_feature_gates_keep_their_form_content(): void
    {
        $this->signInAsAdmin();
        $example = Example::factory()->create();
        $article = Article::factory()->create();
        $product = Product::factory()->create();

        $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]))
            ->assertOk()->assertSee('value="check_boxes_tab"', false)->assertSee('name="is_active"', false);
        $this->get(route('admin_edit', ['section' => 'articles', 'id' => $article->id]))
            ->assertOk()->assertSee('value="block_tab"', false)->assertSee('<the-modal-view', false);
        $this->get(route('admin_edit', ['section' => 'products', 'id' => $product->id]))
            ->assertOk()->assertSee('<product-variants-box', false)->assertSee('value="discount_tab"', false);
    }

    #[Test]
    #[TestWith([true])]
    #[TestWith([false])]
    public function advanced_product_governs_only_the_combinations_tab_of_a_saved_product(bool $advancedProduct): void
    {
        $this->signInAsAdmin();
        config(['eraCms.store.advanced_product' => $advancedProduct]);
        $product = Product::factory()->create();

        $edit = $this->get(route('admin_edit', ['section' => 'products', 'id' => $product->id]))->assertOk()->getContent();

        $this->assertSame(0, $product->variants()->count());
        $this->assertSame($advancedProduct, str_contains($edit, '<tabs-trigger value="combinations_tab"'));
        $this->assertSame($advancedProduct, str_contains($edit, '<tabs-content value="combinations_tab"'));
        $this->assertSame($advancedProduct, str_contains($edit, '<product-variants-box'));
        $this->assertStringContainsString('<tabs-trigger value="discount_tab"', $edit);
        $this->assertStringContainsString('<tabs-content value="discount_tab"', $edit);
        $this->assertStringContainsString('<product-discount-box', $edit);
        $this->get(route('admin_create', ['section' => 'products']))
            ->assertOk()->assertDontSee('value="combinations_tab"', false)->assertDontSee('value="discount_tab"', false);
    }

    #[Test]
    #[TestWith(['examples', Example::class])]
    #[TestWith(['articles', Article::class])]
    #[TestWith(['products', Product::class])]
    public function a_form_remains_denied_when_the_operator_has_no_section_role(string $section, string $modelClass): void
    {
        $this->signInAsAdmin();
        $model = $modelClass::factory()->create();
        config(['eraCms.admin.list.section.'.$section.'.roles' => ['su']]);

        $this->get(route('admin_create', ['section' => $section]))->assertRedirect(admin_resolve_path());
        $this->get(route('admin_edit', ['section' => $section, 'id' => $model->id]))->assertRedirect(admin_resolve_path());
    }

    #[Test]
    public function the_create_page_renders_main_contextual_and_seo_forms(): void
    {
        $this->signInAsAdmin();

        $response = $this->get(route('admin_create', ['section' => 'examples']));

        $response->assertOk();
        $response->assertSee('name="title"', false);
        $response->assertSee('name="is_active"', false);
        $response->assertSee('name="seo_title"', false);
    }

    #[Test]
    public function the_edit_page_renders_main_contextual_and_seo_forms(): void
    {
        $this->signInAsAdmin();
        $example = Example::factory()->create();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertOk();
        $response->assertSee('name="title"', false);
        $response->assertSee('name="is_active"', false);
        $response->assertSee('name="seo_title"', false);
    }

    #[Test]
    public function the_edit_page_header_links_the_section_list_and_names_the_record(): void
    {
        $this->signInAsAdmin();
        $example = Example::factory()->create(['title' => 'Oak stool']);

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertOk();
        $response->assertSeeInOrder([
            'href="'.ma_get_admin_list_url($example).'"',
            trans('admin.models.examples'),
            '<h1',
            'Oak stool',
        ], false);
    }

    #[Test]
    public function the_create_page_header_names_the_new_record(): void
    {
        $this->signInAsAdmin();

        $response = $this->get(route('admin_create', ['section' => 'examples']));

        $response->assertOk();
        $response->assertSeeInOrder(['<h1', trans('admin.label.new'), '</h1>'], false);
    }

    #[Test]
    public function the_edit_page_shows_the_section_help_only_in_the_content_tab(): void
    {
        config(['eraCms.admin.list.section.examples.help' => ['title' => 'Section help', 'message' => 'Editing instructions']]);
        $this->signInAsAdmin();
        $example = Example::factory()->create();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertOk();
        $response->assertSeeInOrder(['<tabs-content value="content_tab"', '<h2', 'Section help', 'Editing instructions', '</tabs-content>', '<tabs-content value="check_boxes_tab"'], false);
    }

    #[Test]
    public function a_section_without_help_shows_no_help_card(): void
    {
        config(['eraCms.admin.list.section.examples.help' => null]);
        $this->signInAsAdmin();
        $example = Example::factory()->create();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertOk();
        $response->assertDontSee('alert-heading', false);
    }

    #[Test]
    public function the_edit_page_tab_title_names_the_record_and_the_section(): void
    {
        config(['eraCms.admin.option.title' => 'Acme CMS']);
        $this->signInAsAdmin();
        $example = Example::factory()->create();
        foreach (['it', 'en'] as $locale) {
            $example->translateOrNew($locale)->title = 'Oak stool';
        }
        $example->save();

        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $sectionLabel = trans('admin.models.examples');
        $response->assertOk();
        $response->assertSee('<title>Oak stool · '.$sectionLabel.' · Acme CMS</title>', false);
    }

    #[Test]
    public function the_edit_page_hands_validation_errors_to_its_form_fields(): void
    {
        $this->signInAsAdmin();
        $example = Example::factory()->create();

        $errors = (new ViewErrorBag)->put('default', new MessageBag(['title' => 'The title field is required.']));

        $response = $this->withSession(['errors' => $errors])
            ->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));

        $response->assertOk();
        $response->assertSee('data-field-errors="'.e(json_encode(['title' => ['The title field is required.']])).'"', false);
    }

    #[Test]
    public function the_view_page_renders(): void
    {
        $this->signInAsAdmin();
        $example = Example::factory()->create();

        $response = $this->get(route('admin_view', ['section' => 'examples', 'id' => $example->id]));

        $response->assertOk();
        $response->assertSee($example->title);
    }

    private function signInAsAdmin(): void
    {
        $this->adminOption = $this->getAdminOptionSetUp();
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }
}
