<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Role;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The list page around its table: the browser tab title.
 */
class AdminListPageChromeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_browser_tab_title_names_the_section_before_the_admin_title(): void
    {
        config(['eraCms.admin.option.title' => 'Acme CMS']);

        $response = $this->actingAs($this->admin('su'), 'admin')->get(route('admin_list', ['section' => 'examples']));

        $this->assertSame(trans('admin.models.examples').' · Acme CMS', $this->xpath($response)->evaluate('string(//title)'));
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $response->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }

    private function admin(string $role, string $locale = 'en'): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => $locale]);
        $adminUser->roles()->attach(Role::factory()->create(['name' => $role, 'level' => 10]));

        return $adminUser;
    }
}
