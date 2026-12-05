<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminToolComponent;
use App\eraCms\Admin\Dictionary\AiFeature;
use App\Models\AdminUser;
use App\Models\AiGeneration;
use App\Models\Role;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The `ai_generations` Admin Section: a read-only log (`read_only`), for super users only.
 */
class AiGenerationAdminTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_super_user_lists_the_generations_newest_first_with_only_the_view_action(): void
    {
        $older = AiGeneration::factory()->create(['created_at' => Carbon::parse('2026-11-01 10:00')]);
        $newer = AiGeneration::factory()->create(['created_at' => Carbon::parse('2026-11-02 10:00')]);
        $this->actingAs($this->adminWithRole('su'), 'admin');

        $this->get(route('admin_list', ['section' => 'ai_generations']))->assertOk();
        $rows = $this->getJson(route('admin_list_data', ['section' => 'ai_generations']))->assertOk()->json('data.rows');

        $this->assertSame([(string) $newer->id, (string) $older->id], array_column($rows, 'id'));
        $this->assertSame(['view'], array_column($rows[0]['actions'], 'key'));
    }

    #[Test]
    public function the_tools_menu_links_a_super_user_to_the_list(): void
    {
        $this->actingAs($this->adminWithRole('su'), 'admin');

        $entry = collect((new AdminToolComponent(Request::create('/')))->getData())->firstWhere('icon', 'robot');

        $this->assertSame(route('admin_list', ['section' => 'ai_generations']), $entry['url']);
    }

    #[Test]
    public function the_list_reads_its_users_without_a_query_per_row(): void
    {
        AiGeneration::factory()->count(5)->for(AdminUser::factory(), 'user')->create();
        AiGeneration::factory()->count(5)->for(AdminUser::factory(), 'user')->create();
        AiGeneration::factory()->count(5)->for(AdminUser::factory(), 'user')->create();
        $this->actingAs($this->adminWithRole('su'), 'admin');

        DB::enableQueryLog();
        $this->getJson(route('admin_list_data', ['section' => 'ai_generations']))->assertOk()->assertJsonCount(15, 'data.rows');

        $userReads = array_filter(DB::getQueryLog(), fn (array $entry): bool => str_starts_with($entry['query'], 'select * from "adminusers" where'));
        $this->assertCount(1, $userReads);
    }

    #[Test]
    public function the_filters_narrow_the_list_by_feature_user_status_and_date(): void
    {
        $author = AdminUser::factory()->create();
        $match = AiGeneration::factory()->for($author, 'user')->create(['created_at' => Carbon::parse('2026-11-05 10:00')]);
        AiGeneration::factory()->create(['feature' => AiFeature::Playground, 'created_at' => Carbon::parse('2026-11-05 10:00')]);
        AiGeneration::factory()->for($author, 'user')->failed()->create(['created_at' => Carbon::parse('2026-11-05 10:00')]);
        AiGeneration::factory()->for($author, 'user')->create(['created_at' => Carbon::parse('2026-10-01 10:00')]);
        AiGeneration::factory()->for(AdminUser::factory(), 'user')->create(['created_at' => Carbon::parse('2026-11-05 10:00')]);
        $this->actingAs($this->adminWithRole('su'), 'admin');

        $response = $this->getJson(route('admin_list_data', [
            'section' => 'ai_generations',
            'feature' => 'seo_suggestion',
            'user_id' => $author->id,
            'status' => 'success',
            'from_date' => '04-11-2026',
            'to_date' => '06-11-2026',
        ]))->assertOk();

        $this->assertSame([(string) $match->id], array_column($response->json('data.rows'), 'id'));
        $this->assertSame(['feature', 'user_id', 'status', 'from_date', 'to_date'], array_column($response->json('data.search.fields'), 'key'));
    }

    #[Test]
    public function the_detail_page_shows_the_generation_and_its_output(): void
    {
        $generation = AiGeneration::factory()->create([
            'model' => 'kimi-k2.6',
            'output' => ['verdict' => 'insufficient', 'reason' => 'Placeholder text.', 'options' => []],
        ]);

        $this->actingAs($this->adminWithRole('su'), 'admin')
            ->get(route('admin_view', ['section' => 'ai_generations', 'id' => $generation->id]))
            ->assertOk()
            ->assertSee('kimi-k2.6')
            ->assertSee('Placeholder text.')
            ->assertSeeInOrder([
                'id="right-sidebar"',
                'href="'.route('admin_list', ['section' => 'ai_generations']).'"',
                'Back to the items list',
            ], false);
    }

    #[Test]
    public function the_export_carries_the_list_columns_driver_and_error_kind_but_never_the_output(): void
    {
        AiGeneration::factory()->failed()->create(['driver' => 'opencode']);
        AiGeneration::factory()->create(['output' => ['text' => 'Never exported']]);

        $csv = $this->actingAs($this->adminWithRole('su'), 'admin')
            ->get(route('admin_exportlist', ['section' => 'ai_generations', 'format' => 'csv']))
            ->assertOk()->baseResponse->getFile()->getContent();

        $this->assertStringContainsString('Driver', $csv);
        $this->assertStringContainsString('Error kind', $csv);
        $this->assertStringContainsString('RequestException', $csv);
        $this->assertStringNotContainsString('Never exported', $csv);
    }

    #[Test]
    public function an_admin_is_sent_back_to_the_admin_home(): void
    {
        $generation = AiGeneration::factory()->create();
        $this->actingAs($this->adminWithRole('admin'), 'admin');

        foreach ([
            route('admin_list', ['section' => 'ai_generations']),
            route('admin_list_data', ['section' => 'ai_generations']),
            route('admin_view', ['section' => 'ai_generations', 'id' => $generation->id]),
            route('admin_exportlist', ['section' => 'ai_generations', 'format' => 'csv']),
        ] as $url) {
            $this->get($url)->assertRedirect(url(admin_resolve_path()));
        }
    }

    #[Test]
    public function a_super_user_is_refused_every_write_route_and_the_log_is_unchanged(): void
    {
        $generation = AiGeneration::factory()->create(['model' => 'kimi-k2.6', 'output' => ['text' => 'Kept as written.']]);
        $before = $generation->fresh()->getAttributes();
        $this->actingAs($this->adminWithRole('su'), 'admin');
        $home = url(admin_resolve_path());
        $section = ['section' => 'ai_generations'];
        $record = $section + ['id' => $generation->id];
        $crud = ['model' => 'AiGeneration', 'id' => $generation->id, 'section' => 'ai_generations'];
        $write = ['model' => 'tampered', 'output' => ['text' => 'Tampered.']];

        $this->get(route('admin_create', $section))->assertRedirect($home);
        $this->post(route('admin_store', $section), $write)->assertRedirect($home);
        $this->get(route('admin_edit', $record))->assertRedirect($home);
        $this->post(route('admin_update', $record), $write)->assertRedirect($home);
        $this->post(route('admin_duplicate', $record))->assertRedirect($home);
        $this->get(route('admin_destroy', $record))->assertStatus(405);

        $this->patchJson(route('admin.api.list_field', $record), ['field' => 'model', 'value' => 'tampered'])->assertForbidden();
        $this->deleteJson(route('admin.api.delete', $record))->assertForbidden();
        $this->postJson(route('admin.crud.create', ['model' => 'AiGeneration', 'section' => 'ai_generations']), $write)->assertForbidden();
        $this->postJson(route('admin.crud.update', $crud), $write)->assertForbidden();
        $this->getJson(route('admin.crud.edit', $crud))->assertForbidden();
        $this->postJson(route('admin.crud.duplicate', $crud))->assertForbidden();

        $this->assertSame(1, AiGeneration::query()->count());
        $this->assertSame($before, $generation->fresh()->getAttributes());
    }

    private function adminWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(
            Role::query()->firstOrCreate(['name' => $role], ['display_name' => ucfirst($role), 'level' => 10])
        );

        return $adminUser;
    }
}
