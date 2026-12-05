<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The metadata form writes only what it sends: an absent field keeps its stored value,
 * a field sent empty is cleared, and `0` or `false` are values like any other.
 */
class AdminFileManagerUpdateTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'it', 'app.locales' => ['it' => 'Italiano', 'en' => 'English']]);
        app()->setLocale('it');
    }

    #[Test]
    public function it_updates_the_media_translations_of_every_locale(): void
    {
        $media = Media::factory()->library()->create();
        foreach (['it', 'en'] as $locale) {
            $translation = $media->translateOrNew($locale);
            $translation->title = "Old title {$locale}";
            $translation->alt = "Old alt {$locale}";
            $translation->description = "Old description {$locale}";
        }
        $media->save();

        $this->postJson($this->updateUrl($media->id), [
            'title' => 'Titolo', 'title_en' => 'Title',
            'alt' => 'Alternativo', 'alt_en' => 'Alternative',
            'description' => 'Descrizione', 'description_en' => 'Description',
        ])->assertOk();

        $this->assertDatabaseHas('media_translations', [
            'media_id' => $media->id, 'locale' => 'it', 'title' => 'Titolo', 'alt' => 'Alternativo', 'description' => 'Descrizione',
        ]);
        $this->assertDatabaseHas('media_translations', [
            'media_id' => $media->id, 'locale' => 'en', 'title' => 'Title', 'alt' => 'Alternative', 'description' => 'Description',
        ]);
    }

    #[Test]
    public function renaming_a_media_leaves_its_other_translations_untouched(): void
    {
        $media = Media::factory()->library()->create();
        foreach (['it', 'en'] as $locale) {
            $translation = $media->translateOrNew($locale);
            $translation->title = "Old title {$locale}";
            $translation->alt = "Old alt {$locale}";
        }
        $media->save();

        $this->postJson($this->updateUrl($media->id), ['title' => 'Nuovo titolo'])->assertOk();

        $this->assertDatabaseHas('media_translations', ['media_id' => $media->id, 'locale' => 'it', 'title' => 'Nuovo titolo', 'alt' => 'Old alt it']);
        $this->assertDatabaseHas('media_translations', ['media_id' => $media->id, 'locale' => 'en', 'title' => 'Old title en', 'alt' => 'Old alt en']);
    }

    #[Test]
    public function a_partial_save_leaves_every_field_it_does_not_send_as_it_is(): void
    {
        $media = $this->describedMedia();

        $this->postJson($this->updateUrl($media->id), ['title' => 'Nuovo titolo'])->assertOk();

        $this->assertStoredBaseFields($media, []);
        $this->assertDatabaseHas('media_translations', ['media_id' => $media->id, 'locale' => 'it', 'title' => 'Nuovo titolo', 'alt' => 'Old alt it']);
        $this->assertDatabaseHas('media_translations', ['media_id' => $media->id, 'locale' => 'en', 'title' => 'Old title en', 'alt' => 'Old alt en']);
    }

    /**
     * @param  array<string, mixed>  $sent
     * @param  array<string, mixed>  $saved
     */
    #[Test]
    #[DataProvider('sentValues')]
    public function a_sent_field_is_saved_even_when_empty_zero_or_false(array $sent, array $saved): void
    {
        $media = $this->describedMedia();

        $this->postJson($this->updateUrl($media->id), $sent)->assertOk();

        $this->assertStoredBaseFields($media, $saved);
        $this->assertDatabaseHas('media_translations', ['media_id' => $media->id, 'locale' => 'it', 'title' => 'Old title it', 'alt' => 'Old alt it']);
    }

    public static function sentValues(): array
    {
        return [
            'optional fields cleared' => [['lang' => null, 'sort' => null, 'media_category_id' => null], ['lang' => null, 'sort' => null, 'media_category_id' => null]],
            'is_active switched off' => [['is_active' => 0], ['is_active' => false]],
            'is_active sent as false' => [['is_active' => false], ['is_active' => false]],
            'sort set to zero' => [['sort' => 0], ['sort' => 0]],
        ];
    }

    #[Test]
    public function the_form_sends_is_active_even_when_it_is_off(): void
    {
        $media = $this->describedMedia();
        $media->update(['is_active' => false]);

        $form = $this->get($this->updateUrl($media->id))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input\s+id="is_active_media_'.$media->id.'"\s+name="is_active"\s+type="hidden"[^>]*value="0"/', $form);
    }

    /** A Library media with every base field and two translations set. */
    private function describedMedia(): Media
    {
        $media = Media::factory()->library()->create(['lang' => 'en', 'sort' => 30, 'media_category_id' => 3, 'is_active' => true]);
        foreach (['it', 'en'] as $locale) {
            $translation = $media->translateOrNew($locale);
            $translation->title = "Old title {$locale}";
            $translation->alt = "Old alt {$locale}";
        }
        $media->save();

        return $media;
    }

    /**
     * @param  array<string, mixed>  $changed  the base fields expected to differ from describedMedia()
     */
    private function assertStoredBaseFields(Media $media, array $changed): void
    {
        $stored = $media->fresh();

        $this->assertSame(
            [...['lang' => 'en', 'sort' => 30, 'media_category_id' => 3, 'is_active' => true], ...$changed],
            ['lang' => $stored->lang, 'sort' => $stored->sort, 'media_category_id' => $stored->media_category_id, 'is_active' => (bool) $stored->is_active],
        );
    }

    private function updateUrl(int $id): string
    {
        return '/'.config('eraCms.admin.option.path')."/api/file-manager/edit/{$id}";
    }
}
