<?php

namespace Tests\Feature\Admin;

use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSection;
use App\Models\AdminUser;
use App\Models\News;
use App\Models\Role;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\SettingsHelper;
use Tests\TestCase;

class AdminSeoGuidelinesTest extends TestCase
{
    use LazilyRefreshDatabase;
    use SettingsHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSeoSuggestionSetting('1');
    }

    #[Test]
    public function without_an_override_the_versioned_unfilled_template_is_used_and_generation_still_works(): void
    {
        Storage::fake('local');
        $this->signIn('admin');
        $template = file_get_contents(config('eraCms.admin.seo_suggestion.guidelines_path'));

        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))->assertOk()
            ->assertJsonPath('data.markdown', $template)
            ->assertJsonPath('data.unfilled', true)
            ->assertJsonPath('data.defaultTone', 'professional')
            ->assertJsonPath('data.canEdit', false);
        $this->suggest()->assertOk()->assertJsonCount(3, 'data.options');
        Storage::disk('local')->assertMissing('seo/seo.md');
    }

    #[Test]
    public function the_default_template_follows_the_admin_language_and_remains_unfilled(): void
    {
        Storage::fake('local');
        $this->signIn('su', 'it');

        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))
            ->assertOk()->assertJsonPath('data.unfilled', true)
            ->assertJsonPath('data.defaultTone', 'professional')
            ->assertJsonPath('data.markdown', file_get_contents(config_path('eraCms/admin/seo.it.md')));
        $this->suggest(['locale' => 'en'])->assertOk();
        Storage::disk('local')->assertMissing('seo/seo.md');
    }

    #[Test]
    public function a_saved_override_keeps_its_language_and_default_tone_when_another_admin_language_is_used(): void
    {
        Storage::fake('local');
        $user = $this->signIn('su', 'it');
        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'technical'])
            ->assertOk()->assertJsonPath('data.defaultTone', 'technical');
        $italian = Storage::disk('local')->get('seo/seo.md');
        $this->assertStringContainsString("## Tono predefinito\n\ntechnical", $italian);

        $user->update(['locale' => 'en']);
        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))
            ->assertOk()->assertJsonPath('data.markdown', $italian)->assertJsonPath('data.defaultTone', 'technical');
        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'friendly'])
            ->assertOk()->assertJsonPath('data.defaultTone', 'friendly');
        $this->assertStringContainsString("## Tono predefinito\n\nfriendly", Storage::disk('local')->get('seo/seo.md'));
        $this->deleteJson(route('admin.api.seo_guidelines.reset'), ['section' => 'news'])
            ->assertOk()->assertJsonPath('data.markdown', file_get_contents(config('eraCms.admin.seo_suggestion.guidelines_path')));
    }

    #[Test]
    public function saving_and_restoring_only_changes_the_private_override_and_returns_to_the_versioned_default(): void
    {
        Storage::fake('local');
        $this->signIn('su');
        $path = config('eraCms.admin.seo_suggestion.guidelines_path');
        $template = file_get_contents($path);
        $markdown = "## Audience\nCeramic collectors\n\n## Default tone\ntechnical\n";

        $this->putJson(route('admin.api.seo_guidelines.save'), ['section' => 'news', 'guidelines' => $markdown])
            ->assertOk()->assertJsonPath('data.markdown', $markdown)->assertJsonPath('data.unfilled', false);
        Storage::disk('local')->assertExists('seo/seo.md');
        $this->assertSame($markdown, Storage::disk('local')->get('seo/seo.md'));
        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))
            ->assertOk()->assertJsonPath('data.markdown', $markdown)->assertJsonPath('data.defaultTone', 'technical');
        $this->deleteJson(route('admin.api.seo_guidelines.reset'), ['section' => 'news'])
            ->assertOk()->assertJsonPath('data.markdown', $template)->assertJsonPath('data.defaultTone', 'professional');
        Storage::disk('local')->assertMissing('seo/seo.md');
        $this->assertSame($template, file_get_contents($path));
    }

    #[Test]
    public function an_empty_override_is_not_replaced_by_the_versioned_default(): void
    {
        Storage::fake('local');
        $this->signIn('su');

        $this->putJson(route('admin.api.seo_guidelines.save'), ['section' => 'news', 'guidelines' => ''])
            ->assertOk()->assertJsonPath('data.markdown', '')->assertJsonPath('data.unfilled', true);
        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))
            ->assertOk()->assertJsonPath('data.markdown', '');
    }

    #[Test]
    public function the_default_template_path_is_configurable(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('client-default.md', "## Audience\nCollectors");
        Config::set('eraCms.admin.seo_suggestion.guidelines_path', Storage::disk('local')->path('client-default.md'));
        $this->signIn('admin', 'it');

        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))
            ->assertOk()->assertJsonPath('data.markdown', "## Audience\nCollectors")->assertJsonPath('data.unfilled', false);
    }

    #[Test]
    public function saving_a_default_tone_preserves_the_other_guidelines_and_preselects_it_in_a_new_panel(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('seo/seo.md', "## Audience\nCollectors\n## Default tone\nfriendly\n## News\nOnly the article");
        $this->signIn('su');

        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'technical'])
            ->assertOk()->assertJsonPath('data.defaultTone', 'technical');

        $panel = SeoSuggestionSection::forSection('news')->panel(new News);
        $this->assertSame('technical', $panel['guidelines']['defaultTone']);
        $this->assertStringContainsString("## Audience\nCollectors", $panel['guidelines']['markdown']);
        $this->assertStringContainsString("## News\nOnly the article", $panel['guidelines']['markdown']);
    }

    #[Test]
    public function a_default_tone_can_be_added_to_free_markdown(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('seo/seo.md', 'Write for ceramic collectors.');
        $this->signIn('su');

        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'friendly'])
            ->assertOk()->assertJsonPath('data.defaultTone', 'friendly');
        $this->assertStringContainsString('Write for ceramic collectors.', Storage::disk('local')->get('seo/seo.md'));
    }

    #[Test]
    public function an_admin_can_read_and_generate_but_cannot_change_guidelines_or_the_default_tone(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('seo/seo.md', 'Original guidance');
        $this->signIn('admin');

        $this->putJson(route('admin.api.seo_guidelines.save'), ['section' => 'news', 'guidelines' => 'Changed'])->assertForbidden();
        $this->deleteJson(route('admin.api.seo_guidelines.reset'), ['section' => 'news'])->assertForbidden();
        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'friendly'])->assertForbidden();
        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))->assertOk();
        $this->suggest()->assertOk();
        $this->assertSame('Original guidance', Storage::disk('local')->get('seo/seo.md'));
    }

    #[Test]
    public function reading_requires_a_role_on_the_section_and_writing_requires_authentication(): void
    {
        Storage::fake('local');
        $this->putJson(route('admin.api.seo_guidelines.save'), ['section' => 'news', 'guidelines' => 'Changed'])->assertUnauthorized();
        $this->signIn('admin');
        Config::set('eraCms.admin.list.section.news.roles', ['su']);

        $this->getJson(route('admin.api.seo_guidelines', ['section' => 'news']))->assertForbidden();
        Storage::disk('local')->assertMissing('seo/seo.md');
    }

    #[Test]
    public function the_byte_limit_accepts_the_boundary_and_rejects_overlong_utf8_without_replacing_the_override(): void
    {
        Storage::fake('local');
        Config::set('eraCms.admin.seo_suggestion.guidelines_max_bytes', 6);
        $this->signIn('su');

        $this->putJson(route('admin.api.seo_guidelines.save'), ['section' => 'news', 'guidelines' => 'èèè'])
            ->assertOk()->assertJsonPath('data.markdown', 'èèè');
        $this->putJson(route('admin.api.seo_guidelines.save'), ['section' => 'news', 'guidelines' => 'èèèa'])
            ->assertUnprocessable()->assertJsonValidationErrors(['guidelines' => 'Site guidelines must not exceed 6 bytes.']);
        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'friendly'])
            ->assertUnprocessable()->assertJsonValidationErrors(['guidelines' => 'Site guidelines must not exceed 6 bytes.']);
        $this->assertSame('èèè', Storage::disk('local')->get('seo/seo.md'));
    }

    #[Test]
    public function only_configured_tones_can_be_generated_or_saved_as_default(): void
    {
        Storage::fake('local');
        $this->signIn('su');
        Config::set('eraCms.admin.seo_suggestion.tones', ['concise' => 'admin.client.concise']);
        Config::set('eraCms.admin.seo_suggestion.default_tone', 'concise');

        $this->suggest(['tone' => 'concise'])->assertOk();
        $this->suggest(['tone' => 'friendly'])->assertUnprocessable()->assertJsonValidationErrors('tone');
        $this->patchJson(route('admin.api.seo_guidelines.tone'), ['section' => 'news', 'tone' => 'friendly'])
            ->assertUnprocessable()->assertJsonValidationErrors('tone');
        Storage::disk('local')->assertMissing('seo/seo.md');
    }

    #[Test]
    public function simulated_options_reflect_the_selected_tone_and_guideline_presence_including_regeneration(): void
    {
        Storage::fake('local');
        $this->signIn('admin');
        $friendly = $this->suggest(['tone' => 'friendly'])->assertOk()->json('data.options');
        $technical = $this->suggest(['tone' => 'technical', 'avoid' => $friendly])->assertOk()->json('data.options');
        $this->assertStringContainsString('[friendly]', $friendly[0]['description']);
        $this->assertStringContainsString('[technical]', $technical[0]['description']);
        $this->assertNotSame($friendly, $technical);

        Storage::disk('local')->put('seo/seo.md', "## Audience\nCollectors");
        $withGuidelines = $this->suggest(['tone' => 'technical'])->assertOk()->json('data.options');
        $this->assertStringContainsString('[technical / seo.md]', $withGuidelines[0]['description']);
    }

    private function signIn(string $role, string $locale = 'en'): AdminUser
    {
        $user = AdminUser::factory()->create(['locale' => $locale]);
        $user->roles()->attach(Role::factory()->create(['name' => $role, 'level' => $role === 'su' ? 100 : 10]));
        $this->actingAs($user, 'admin');

        return $user;
    }

    /** @param array<string, mixed> $payload */
    private function suggest(array $payload = []): TestResponse
    {
        return $this->postJson(route('admin.api.seo_suggestion'), [
            'section' => 'news', 'locale' => 'en', 'sources' => ['title' => 'Handmade ceramic bowls'], ...$payload,
        ]);
    }
}
