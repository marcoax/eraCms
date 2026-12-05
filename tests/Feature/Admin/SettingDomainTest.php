<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Role;
use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettingDomainTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function creating_a_setting_without_a_domain_returns_422_and_saves_nothing(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->postJson(route('admin.crud.create', ['section' => 'settings', 'model' => 'Setting']), [
            'key' => 'cookie_banner',
            'value' => '1',
            'domain' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('domain')
            ->assertJsonPath('errors.domain.0', trans('validation.required', ['attribute' => 'domain']));

        $this->assertDatabaseMissing('settings', ['key' => 'cookie_banner']);
    }

    #[Test]
    public function clearing_a_setting_domain_in_the_modal_returns_422_and_keeps_it(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $setting = Setting::factory()->create(['domain' => 'website', 'key' => 'cookie_banner', 'value' => '1']);

        $this->postJson(route('admin.crud.update', ['section' => 'settings', 'model' => 'Setting', 'id' => $setting->id]), [
            'key' => 'cookie_banner',
            'value' => '1',
            'domain' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('domain')
            ->assertJsonPath('errors.domain.0', trans('validation.required', ['attribute' => 'domain']));

        $this->assertSame('website', $setting->fresh()->domain);
    }

    #[Test]
    public function clearing_a_setting_domain_inline_returns_422_and_keeps_it(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $setting = Setting::factory()->create(['domain' => 'website']);

        $this->patchJson(route('admin.api.list_field', ['section' => 'settings', 'id' => $setting->id]), [
            'field' => 'domain',
            'value' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('value')
            ->assertJsonPath('errors.value.0', trans('validation.required', ['attribute' => trans('admin.label.domain')]));

        $this->assertSame('website', $setting->fresh()->domain);
    }

    #[Test]
    public function inserting_a_setting_without_a_domain_fails_in_the_database(): void
    {
        try {
            Setting::query()->create(['key' => 'orphan', 'value' => 'x']);
            $this->fail('A setting without a domain was inserted.');
        } catch (QueryException) {
            $this->assertDatabaseCount('settings', 0);
        }
    }

    #[Test]
    public function the_settings_list_edits_domain_inline_and_filters_by_its_distinct_values(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $web = Setting::factory()->create(['domain' => 'web', 'key' => 'web_key']);
        Setting::factory()->create(['domain' => 'website', 'key' => 'website_key']);
        Setting::factory()->create(['domain' => 'edit', 'key' => 'edit_key']);
        Setting::factory()->create(['domain' => '', 'key' => 'blank_key']);

        $open = $this->getJson(route('admin_list_data', ['section' => 'settings']))->assertOk();
        $domain = collect($open->json('data.search.fields'))->firstWhere('key', 'domain');
        $this->assertSame([
            ['value' => 'edit', 'label' => 'edit'],
            ['value' => 'web', 'label' => 'web'],
            ['value' => 'website', 'label' => 'website'],
        ], $domain['options']);
        $this->assertNotNull(collect($open->json('data.rows'))->firstWhere('id', (string) $web->id));
        $cell = collect(collect($open->json('data.rows'))->firstWhere('id', (string) $web->id)['cells'])->firstWhere('column', 'domain');
        $this->assertNotNull($cell['edit']);

        $filtered = $this->getJson(route('admin_list_data', ['section' => 'settings', 'domain' => 'web']))->assertOk();

        $this->assertSame([(string) $web->id], array_column($filtered->json('data.rows'), 'id'));
    }

    #[Test]
    public function a_renamed_domain_appears_in_the_filter_on_the_next_load(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $setting = Setting::factory()->create(['domain' => 'old-name']);

        $this->patchJson(route('admin.api.list_field', ['section' => 'settings', 'id' => $setting->id]), [
            'field' => 'domain',
            'value' => 'privacy',
        ])->assertSuccessful();

        $domain = collect($this->getJson(route('admin_list_data', ['section' => 'settings']))->assertOk()
            ->json('data.search.fields'))->firstWhere('key', 'domain');

        $this->assertSame([['value' => 'privacy', 'label' => 'privacy']], $domain['options']);
        $this->assertSame('privacy', $setting->fresh()->domain);
    }

    #[Test]
    public function distinct_options_work_on_another_section_and_leave_select_data_unchanged(): void
    {
        $this->actingAs($this->admin('su'), 'admin');
        config(['eraCms.admin.list.section.examples.field_searchable' => [
            'color' => ['type' => 'select', 'label' => 'color', 'field' => 'color', 'options_from' => 'distinct', 'mode' => 'strict'],
            'is_active' => ['type' => 'select', 'label' => 'is_active', 'field' => 'is_active', 'mode' => 'strict', 'select_data' => [1 => 'btn_yes', 0 => 'btn_no']],
        ]]);
        Example::factory()->create(['color' => 'red']);
        Example::factory()->create(['color' => 'reddish']);
        Example::factory()->create(['color' => '']);

        $fields = collect($this->getJson(route('admin_list_data', ['section' => 'examples']))->assertOk()
            ->json('data.search.fields'))->keyBy('key');

        $this->assertSame([['value' => 'red', 'label' => 'red'], ['value' => 'reddish', 'label' => 'reddish']], $fields['color']['options']);
        $this->assertSame([['value' => '1', 'label' => 'Yes'], ['value' => '0', 'label' => 'No']], $fields['is_active']['options']);
    }

    private function admin(string $role = 'admin'): AdminUser
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10]));

        return $admin;
    }
}
