<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Example;
use App\Models\Role;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Every field of the admin form is named by its label and exposes whether it
 * is required and its help to assistive technologies.
 */
class AdminFormAccessibleLabelsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_field_label_points_at_its_control_or_names_its_group(): void
    {
        $page = $this->editPage();

        $labels = $page->querySelectorAll('label[id^="field-"]');

        $this->assertGreaterThan(20, $labels->length);
        foreach ($labels as $label) {
            $for = $label->getAttribute('for');
            $named = $for
                ? $page->getElementById($for)
                : $page->querySelector('[aria-labelledby~="'.$label->getAttribute('id').'"]');
            $this->assertNotNull($named, 'Nothing is named by '.$label->getAttribute('id'));
        }
    }

    #[Test]
    public function the_label_points_at_the_control_of_its_own_locale(): void
    {
        $page = $this->editPage();

        $this->assertSame('field-title', $page->getElementById('field-title-label')->getAttribute('for'));
        $this->assertSame('field-title_en', $page->getElementById('field-title_en-label')->getAttribute('for'));
        $this->assertSame('description_en', $page->getElementById('field-description_en')->getAttribute('name'));
        $this->assertSame('article_id', $page->getElementById('field-article_id')->getAttribute('name'));
    }

    #[Test]
    public function ids_are_unique_in_the_page_with_several_locales(): void
    {
        $page = $this->editPage();

        $ids = array_map(fn (Element $element): string => $element->getAttribute('id'), iterator_to_array($page->querySelectorAll('[id]')));

        $this->assertSame([], array_values(array_diff_assoc($ids, array_unique($ids))));
    }

    #[Test]
    public function required_fields_expose_aria_required_and_hide_the_asterisk(): void
    {
        $page = $this->editPage();

        foreach (['field-title', 'field-title_en', 'field-article_2_id', 'field-sort'] as $id) {
            $this->assertSame('true', $page->getElementById($id)->getAttribute('aria-required'), $id);
        }
        $this->assertFalse($page->getElementById('field-article_id')->hasAttribute('aria-required'));
        $this->assertSame('true', $page->querySelector('#field-sort-label mark')->getAttribute('aria-hidden'));
    }

    #[Test]
    public function the_field_help_describes_its_control(): void
    {
        $page = $this->editPage();

        $this->assertSame('field-date-help', $page->getElementById('field-date')->getAttribute('aria-describedby'));
        $this->assertSame('Data Picker sample', $page->getElementById('field-date-help')->textContent);
        $this->assertFalse($page->getElementById('field-article_id')->hasAttribute('aria-describedby'));
    }

    #[Test]
    public function fields_without_a_single_native_control_are_named_by_their_label(): void
    {
        $page = $this->editPage();

        $this->assertSame('radiogroup', $page->querySelector('[aria-labelledby="field-is_active-label"]')->getAttribute('role'));
        $this->assertSame('group', $page->querySelector('[aria-labelledby="field-map-label"]')->getAttribute('role'));
        $this->assertSame('group', $page->querySelector('[aria-labelledby="field-image_media_id-label"]')->getAttribute('role'));
        $this->assertFalse($page->getElementById('field-is_active-label')->hasAttribute('for'));
    }

    #[Test]
    public function an_upload_label_names_the_file_input_the_dropzone_takes_over(): void
    {
        $page = $this->editPage();

        $this->assertFalse($page->getElementById('field-image-label')->hasAttribute('for'));
        $this->assertSame('field-image-label', $page->getElementById('file_upload_image')->getAttribute('aria-labelledby'));
        $this->assertFalse($page->getElementById('field-image_crop-label')->hasAttribute('for'));
        $this->assertSame('field-image_crop-label', $page->getElementById('cropper-upload-image_crop')->getAttribute('aria-labelledby'));
    }

    private function editPage(): HTMLDocument
    {
        $this->signInAsAdmin();
        // an empty relation renders its select without `</select>`, which swallows the rest of the form
        Article::factory()->create(['parent_id' => 0, 'it' => ['title' => 'Guida'], 'en' => ['title' => 'Guide']]);
        $example = Example::factory()->create();

        $html = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]))->assertOk()->getContent();

        return HTMLDocument::createFromString($html, LIBXML_NOERROR);
    }

    private function signInAsAdmin(): void
    {
        $adminUser = AdminUser::factory()->create();
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 10]));
        $this->actingAs($adminUser, 'admin');
    }
}
