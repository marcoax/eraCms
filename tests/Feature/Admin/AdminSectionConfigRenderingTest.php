<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Block;
use App\Models\Product;
use App\Models\Role;
use App\Models\Widget;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSectionConfigRenderingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[DataProvider('editTemplates')]
    public function edit_templates_render_section_help_media_and_seo(string $section, string $model, string $template): void
    {
        $article = $model::factory()->create();
        config([
            "eraCms.admin.list.section.{$section}.editTemplate" => $template,
            "eraCms.admin.list.section.{$section}.help" => ['title' => 'Section help', 'message' => 'Editing instructions'],
            "eraCms.admin.list.section.{$section}.showSeo" => '1',
            "eraCms.admin.list.section.{$section}.showMedia" => 1,
            "eraCms.admin.list.section.{$section}.showMediaCropper" => true,
            "eraCms.admin.list.section.{$section}.mediaCropper" => ['ratio' => 1.5, 'format' => 'png', 'width' => 300],
        ]);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin_edit', ['section' => $section, 'id' => $article->id]));

        $response->assertOk()->assertSee('Section help')->assertSee('Editing instructions')
            ->assertSee('<admin-edit-tabs data-admin-edit>', false)
            ->assertSee('<tabs-trigger value="seo_tab">', false)
            ->assertSee('<tabs-content value="seo_tab" force-mount>', false)
            ->assertSee('<tabs-trigger value="media_tab">', false)
            ->assertSee('<tabs-content value="media_tab" force-mount class="flex flex-col gap-6">', false);
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $cropper = $document->getElementById('cropper-upload-media');
        $this->assertNotNull($cropper);
        $this->assertEquals([
            'cropper' => ['aspectRatio' => 1.5, 'viewMode' => 0, 'dragMode' => 'move'],
            'canvas' => ['format' => 'png', 'width' => 300, 'imageSmoothingEnabled' => true, 'imageSmoothingQuality' => 'high'],
        ], json_decode($cropper->getAttribute('data-config'), true, flags: JSON_THROW_ON_ERROR));
    }

    /** @return array<string, array{string, class-string<Model>, string}> */
    public static function editTemplates(): array
    {
        return [
            'shared' => ['widgets', Widget::class, 'admin.edit'],
            'article' => ['articles', Article::class, 'admin.article.edit'],
            'product' => ['products', Product::class, 'admin.product.edit'],
        ];
    }

    #[Test]
    public function disabled_form_flags_and_null_tabs_remain_hidden(): void
    {
        $widget = Widget::factory()->create();
        config([
            'eraCms.admin.list.section.widgets.showSeo' => 2,
            'eraCms.admin.list.section.widgets.showMedia' => 2,
            'eraCms.admin.list.section.widgets.showBlock' => null,
            'eraCms.admin.list.section.widgets.tabs' => null,
        ]);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin_edit', ['section' => 'widgets', 'id' => $widget->id]));

        $response->assertOk()->assertDontSee('value="seo_tab"', false)
            ->assertDontSee('value="media_tab"', false)->assertDontSee('value="block_tab"', false);
    }

    #[Test]
    public function a_configured_tab_without_fields_is_left_out_and_related_sections_render_through_the_shared_form(): void
    {
        $parent = Article::factory()->create();
        $child = Article::factory()->create(['parent_id' => $parent->id, 'title' => 'Related section record']);
        config([
            'eraCms.admin.list.section.articles.editTemplate' => 'admin.edit',
            'eraCms.admin.list.section.articles.tabs' => ['custom' => ['title' => 'custom', 'icon' => 'fa-check', 'context' => 'extra']],
            'eraCms.admin.list.section.articles.relations' => [
                'children' => ['model' => 'articles', 'foreign_relation' => 'parent', 'fields' => ['title']],
            ],
        ]);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin_edit', ['section' => 'articles', 'id' => $parent->id]));

        $response->assertDontSee('value="extra_tab"', false)
            ->assertSee('Related section record')->assertSee(ma_get_admin_edit_url($child), false);
    }

    #[Test]
    public function a_configured_tab_whose_fields_the_form_does_not_render_on_the_record_is_left_out(): void
    {
        $tab = fn (string $context): array => ['title' => $context, 'icon' => 'key', 'context' => $context];
        $config = AdminSectionConfig::fromArray(['model' => 'Faq', 'title' => 'Faq', 'tabs' => [
            'kept' => $tab('kept'), 'not_displayed' => $tab('not_displayed'), 'other_record' => $tab('other_record'), 'seo_key' => $tab('seo_key'),
        ]], 'faqs');
        $record = new class extends Model implements HasFieldSpec
        {
            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                $field = ['type' => 'string', 'display' => 1, 'label' => 'Field'];

                return [
                    'shown' => $field + ['context' => 'kept'],
                    'off' => ['display' => 0, 'context' => 'not_displayed'] + $field,
                    'limited' => $field + ['context' => 'other_record', 'record_ids_only' => [9]],
                    'seo_note' => $field + ['context' => 'seo_key'],
                ];
            }
        };
        $record->setAttribute('id', 7);
        $record->exists = true;

        $this->assertSame(['kept'], array_keys($config->tabsFor($record)));
    }

    #[Test]
    public function list_actions_filters_and_the_modal_projection_keep_their_contracts(): void
    {
        Widget::factory()->create();
        $config = config('eraCms.admin.list.section.widgets');
        $config['actions']['create'] = ['roles' => ['su']];
        $config['actions']['export'] = ['roles' => ['su']];
        $config['actions']['create-modal'] = 1;
        $config['field_searchable'] = [
            'is_active' => ['type' => 'integer', 'label' => 'Active filter'],
            'title' => ['type' => 'text', 'label' => 'Restricted filter', 'roles' => ['su']],
        ];
        $config['tabs'] = null;
        $config['title'] = 'Quoted & "escaped" title';
        $config['modal'] = ['fullscreen' => true];
        config(['eraCms.admin.list.section.widgets' => $config]);

        $this->actingAs($this->admin('admin'), 'admin');
        $data = $this->getJson(route('admin_list_data', ['section' => 'widgets']))->assertOk();
        $response = $this->get(route('admin_list', ['section' => 'widgets']))->assertOk();

        $this->assertSame(['create-modal'], array_column($data->json('data.actions'), 'key'));
        $this->assertSame(['is_active'], array_column($data->json('data.search.fields'), 'key'));
        $this->assertSame([
            'section' => 'widgets',
            'title' => 'Quoted & "escaped" title',
            'model' => 'Widget',
            'showSeo' => false,
            'tabs' => [],
            'modal' => ['fullscreen' => true],
        ], $this->modalPayload($response->getContent()));
    }

    #[Test]
    public function block_modal_receives_its_section_projection_and_keeps_its_edit_parameters(): void
    {
        $article = Article::factory()->create();
        $block = Block::factory()->create(['model_id' => $article->id, 'model_type' => Article::class, 'is_active' => 1]);
        $config = config('eraCms.admin.list.section.blocks');
        $config['list_query_string_parameters'] = ['model_id'];
        config(['eraCms.admin.list.section.blocks' => $config]);
        request()->merge(['model_id' => $article->id]);

        $view = $this->view('admin.helper.blocks', compact('article'));

        $view->assertSee('href="'.ma_get_admin_edit_url($block).'?model_id='.$article->id.'"', false);
        $this->assertSame(
            ['section' => 'blocks', 'title' => 'Pages', 'model' => 'Block', 'showSeo' => false, 'tabs' => [], 'modal' => null],
            $this->modalPayload((string) $view)
        );
    }

    #[Test]
    public function the_gallery_modal_receives_the_media_projection_and_saves_through_the_record(): void
    {
        $article = Article::factory()->create();

        $view = $this->view('admin.helper.media_images', ['article' => $article, 'sectionConfig' => AdminSectionConfig::forSection('articles')]);

        $this->assertSame(
            ['section' => 'media', 'title' => 'Media', 'model' => 'Media', 'showSeo' => false, 'tabs' => [], 'modal' => null],
            $this->modalPayload((string) $view)
        );
        $view->assertSee('attached-to-record="'.$article->id.'"', false);
    }

    #[Test]
    public function the_modal_projection_keeps_a_section_seo_flag_and_tabs_and_leaves_backend_settings_out(): void
    {
        $projection = AdminSectionConfig::fromArray([
            'model' => 'Faq',
            'title' => 'Faq',
            'showSeo' => 1,
            'tabs' => ['tokens' => ['title' => 'api_tokens', 'icon' => 'key', 'context' => 'api_tokens']],
            'modal' => ['fullscreen' => false],
            'roles' => ['su'],
            'field' => ['title' => ['type' => 'text']],
            'joinTable' => 'categories',
            'field_exportable' => ['title' => 'Title'],
            'whereFilter' => 'is_active = 1',
        ], 'faqs')->forModal();

        $this->assertSame(
            [
                'section' => 'faqs', 'title' => 'Faq', 'model' => 'Faq', 'showSeo' => true,
                'tabs' => [['context' => 'api_tokens', 'title' => 'API tokens', 'icon' => 'key']],
                'modal' => ['fullscreen' => false],
            ],
            $projection
        );
    }

    #[Test]
    public function in_italian_the_block_list_headers_are_translated_and_its_order_field_is_numeric(): void
    {
        app()->setLocale('it');
        $article = Article::factory()->create();
        $block = Block::factory()->create(['model_id' => $article->id, 'model_type' => Article::class, 'is_active' => 1]);
        config([
            'eraCms.admin.list.section.blocks.list_query_string_parameters' => ['title', 'is_active'],
            'eraCms.admin.list.section.blocks.field_searchable.is_active' => ['type' => 'integer', 'roles' => ['su']],
        ]);
        $this->actingAs($this->admin('admin'), 'admin');
        request()->query->replace(['title' => 'Block', 'is_active' => '1']);

        $view = $this->view('admin.helper.blocks', compact('article'));

        $edit = route('admin_edit', ['section' => 'blocks', 'id' => $block->id, 'title' => 'Block']);
        $view->assertSee('href="'.e($edit).'"', false);
        $view->assertSeeInOrder(['<th>ID</th>', '<th>Immagine</th>', '<th>Titolo</th>', '<th>Sottotitolo</th>', '<th>Ordinamento</th>', '<th>Stato</th>', '<th>Azioni</th>'], false);
        $document = new DOMDocument;
        $document->loadHTML((string) $view, LIBXML_NOERROR | LIBXML_NOWARNING);
        $sortInputs = new DOMXPath($document)->query('//tr[@id="box_Block_'.$block->id.'"]//input[@data-list-name="sort"]');
        $this->assertCount(1, $sortInputs);
        $this->assertSame('number', $sortInputs->item(0)->getAttribute('type'));
    }

    /** @return array<string, mixed> */
    private function modalPayload(string $html): array
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $modal = $document->getElementsByTagName('the-modal-view')->item(0);

        $this->assertNotNull($modal);

        return json_decode($modal->getAttribute(':modal-config'), true, flags: JSON_THROW_ON_ERROR);
    }

    private function admin(string $role = 'su'): AdminUser
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => $role, 'level' => 1]));

        return $admin;
    }
}
