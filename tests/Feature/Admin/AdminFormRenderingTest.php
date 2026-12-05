<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminForm;
use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Tools\ValueObject\Form\VueObject;
use DOMDocument;
use DOMXPath;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminFormRenderingTest extends TestCase
{
    #[Test]
    public function the_form_returns_html_without_writing_to_the_output_buffer(): void
    {
        ob_start();
        $html = call_user_func([new AdminForm, 'get'], $this->modelWithHeader('Details'));
        $output = ob_get_clean();

        $this->assertSame('', $output);
        $this->assertInstanceOf(Htmlable::class, $html);
        $this->assertStringContainsString('value="Ordinary title"', $html->toHtml());
    }

    /** @return array<string, array{string, string}> */
    public static function vueFieldValueAttributes(): array
    {
        return [
            'clearable' => ['clearable-input-component', 'input-text'],
            'copyable' => ['copyable-input-component', 'input-text'],
            'generator' => ['generator-input-component', 'input-text'],
            'installer component' => ['installer-slug-field', 'input_text'],
        ];
    }

    #[Test]
    #[DataProvider('vueFieldValueAttributes')]
    public function vue_form_fields_pass_the_current_value_to_the_component(string $componentName, string $valueAttribute): void
    {
        $model = new class extends Model implements HasFieldSpec
        {
            public string $componentName;

            /** @return array<string, array<string, mixed>> */
            public function getFieldSpec(): array
            {
                return ['slug' => new VueObject(componentName: $this->componentName)->toArray() + ['label' => 'Slug']];
            }
        };
        $model->componentName = $componentName;
        $model->setAttribute('slug', 'Current "slug" & text');

        $markup = new AdminForm()->get($model)->toHtml();

        $document = new DOMDocument;
        $document->loadHTML($markup, LIBXML_NOERROR | LIBXML_NOWARNING);
        $this->assertSame('Current "slug" & text', new DOMXPath($document)->evaluate("string(//{$componentName}[@name='slug']/@{$valueAttribute})"));
    }

    #[Test]
    public function configurable_headers_are_escaped(): void
    {
        $dangerousHeader = '<script>alert("unsafe")</script>';

        ob_start();
        $html = call_user_func([new AdminForm, 'get'], $this->modelWithHeader($dangerousHeader));
        ob_get_clean();
        $markup = $html->toHtml();

        $this->assertStringNotContainsString($dangerousHeader, $markup);
        $this->assertStringContainsString('&lt;script&gt;', $markup);
    }

    #[Test]
    public function ordinary_form_markup_matches_the_pre_change_baseline(): void
    {
        $markup = Blade::render(
            '{{ $adminForm->get($model) }}',
            ['adminForm' => new AdminForm, 'model' => $this->modelWithHeader('Details')]
        );
        $document = new DOMDocument;
        $document->loadHTML($markup, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $this->assertSame('Details', $xpath->evaluate('string(//h2)'));
        $this->assertSame('Title', trim($xpath->evaluate('string(//label[@for="field-title"])')));
        $inputs = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " cssRow ")]//input[@name="title"]');
        $this->assertCount(1, $inputs);
        $input = $inputs->item(0);
        $this->assertSame('text', $input->getAttribute('type'));
        $this->assertSame('Ordinary title', $input->getAttribute('value'));
        $this->assertContains('form-control', explode(' ', $input->getAttribute('class')));
        $this->assertSame('off', $input->getAttribute('autocomplete'));
    }

    #[Test]
    public function the_same_instance_can_render_main_contextual_and_seo_forms_without_leaking_fields(): void
    {
        $form = new AdminForm;
        $model = new class extends Model implements HasFieldSpec
        {
            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                $field = ['type' => 'string', 'display' => 1, 'label' => 'Title'];

                return [
                    'title' => $field,
                    'subtitle' => $field + ['context' => 'details'],
                    'seo_title' => $field,
                ];
            }
        };

        $main = $form->get($model)->toHtml();
        $contextual = $form->context('details')->get($model)->toHtml();
        $seo = $form->context(null)->getSeo($model)->toHtml();
        $mainAgain = $form->get($model)->toHtml();

        $this->assertStringContainsString('name="title"', $main);
        $this->assertStringNotContainsString('name="subtitle"', $main);
        $this->assertStringNotContainsString('name="seo_title"', $main);

        $this->assertStringContainsString('name="subtitle"', $contextual);
        $this->assertStringNotContainsString('name="title"', $contextual);
        $this->assertStringNotContainsString('name="seo_title"', $contextual);

        $this->assertStringContainsString('name="seo_title"', $seo);
        $this->assertStringNotContainsString('name="title"', $seo);
        $this->assertStringNotContainsString('name="subtitle"', $seo);
        $this->assertSame($main, $mainAgain);
    }

    #[Test]
    public function a_field_limited_to_saved_or_listed_records_renders_only_on_them(): void
    {
        $form = new AdminForm;

        $other = $form->get($this->recordWithLimitedFields(7))->toHtml();
        $listed = $form->get($this->recordWithLimitedFields(9))->toHtml();
        $unsaved = $form->get($this->recordWithLimitedFields(null))->toHtml();
        $listedInTab = $form->context('extra')->get($this->recordWithLimitedFields(9))->toHtml();
        $otherInTab = $form->context('extra')->get($this->recordWithLimitedFields(7))->toHtml();

        $this->assertStringContainsString('name="title"', $other);
        $this->assertStringContainsString('name="saved_only"', $other);
        $this->assertStringNotContainsString('name="listed_only"', $other);
        $this->assertStringContainsString('name="listed_only"', $listed);
        $this->assertStringContainsString('name="title"', $unsaved);
        $this->assertStringNotContainsString('name="saved_only"', $unsaved);
        $this->assertStringContainsString('name="listed_in_tab"', $listedInTab);
        $this->assertStringContainsString('name="kept_in_tab"', $otherInTab);
        $this->assertStringNotContainsString('name="listed_in_tab"', $otherInTab);
    }

    /** A record with fields limited to saved records and to record 9, saved with the id given (null: unsaved). */
    private function recordWithLimitedFields(?int $id): Model
    {
        $record = new class extends Model implements HasFieldSpec
        {
            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                $field = ['type' => 'string', 'display' => 1, 'label' => 'Field'];

                return [
                    'title' => $field,
                    'saved_only' => $field + ['saved_record_only' => true],
                    'listed_only' => $field + ['record_ids_only' => [9]],
                    'kept_in_tab' => $field + ['context' => 'extra'],
                    'listed_in_tab' => $field + ['context' => 'extra', 'record_ids_only' => [9]],
                ];
            }
        };

        if ($id !== null) {
            $record->setAttribute('id', $id);
            $record->exists = true;
        }

        return $record;
    }

    #[Test]
    public function a_configured_tab_keeps_text_revision_commands_for_its_fields(): void
    {
        $model = new class extends Model implements HasFieldSpec
        {
            /** @return array<string, array<string, mixed>> */
            public function getFieldSpec(): array
            {
                return ['title' => ['type' => 'string', 'display' => 1, 'label' => 'Title', 'context' => 'details']];
            }
        };
        $model->setAttribute('title', 'Handmade bowls');

        $html = view('admin.helper.edit_form_tab_content', [
            'article' => $model,
            'tab' => ['context' => 'details'],
            'textRevision' => ['section' => 'articles', 'modes' => ['grammar', 'improve'], 'fields' => ['title' => ['maxLength' => 255, 'html' => false]]],
        ])->render();

        $this->assertStringContainsString('value="Handmade bowls"', $html);
        $this->assertStringContainsString('<text-revision-button', $html);
        $this->assertStringContainsString('field="title"', $html);
        $this->assertStringContainsString(':max-length="255"', $html);
    }

    private function modelWithHeader(string $header): Model
    {
        return new class($header) extends Model implements HasFieldSpec
        {
            public function __construct(private readonly string $header = '')
            {
                parent::__construct();
                $this->setAttribute('title', 'Ordinary title');
            }

            /**
             * @return array<string, array<string, mixed>>
             */
            public function getFieldSpec(): array
            {
                return [
                    'title' => [
                        'type' => 'string',
                        'display' => 1,
                        'hidden' => 0,
                        'label' => 'Title',
                        'headerLabel' => $this->header,
                    ],
                ];
            }
        };
    }
}
