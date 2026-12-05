<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The admin list honours only the page sizes its selector offers, so the rows
 * on the page and the selected option always agree.
 */
class AdminListPageSizeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function an_offered_page_size_paginates_the_list(): void
    {
        Article::factory()->count(6)->create();

        $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles', 'per_page' => 5]))
            ->assertJsonPath('data.pagination.perPage', 5);
    }

    #[Test]
    #[TestWith(['abc'])]
    #[TestWith(['10'])]
    #[TestWith(['0'])]
    #[TestWith(['-5'])]
    #[TestWith(['1000000'])]
    public function a_page_size_the_selector_does_not_offer_falls_back_to_the_default(string $perPage): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->getJson(route('admin_list_data', ['section' => 'articles', 'per_page' => $perPage]))
            ->assertJsonPath('data.pagination.perPage', 25);
    }

    private function admin(): AdminUser
    {
        $admin = AdminUser::factory()->create(['locale' => 'en']);
        $admin->roles()->attach(Role::factory()->create(['name' => 'su', 'level' => 1]));

        return $admin;
    }
}
