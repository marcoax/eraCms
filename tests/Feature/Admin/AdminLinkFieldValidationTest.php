<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\News;
use App\Models\NewsTranslation;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * A `LinkObject` field holds what the site button resolves (`Ui\Button::getLink()`):
 * a full http(s) URL or the id of a page. Anything else would render a broken link.
 */
class AdminLinkFieldValidationTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    private AdminUser $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminOption = $this->getAdminOptionSetUp();
        $this->adminUser = AdminUser::factory()->create();
        $this->adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($this->adminUser, 'admin');
    }

    #[Test]
    #[TestWith(['https://example.com/landing'])]
    #[TestWith(['http://example.com'])]
    #[TestWith([''])]
    public function a_full_url_or_an_empty_link_is_saved(string $link): void
    {
        $news = $this->news();

        $this->updateLink($news, $link)->assertSessionHasNoErrors();

        $this->assertSame($link, (string) $news->refresh()->link);
    }

    #[Test]
    public function the_id_of_an_existing_page_is_saved(): void
    {
        $news = $this->news();
        $page = Article::factory()->create();

        $this->updateLink($news, (string) $page->id)->assertSessionHasNoErrors();

        $this->assertSame((string) $page->id, $news->refresh()->link);
    }

    #[Test]
    #[TestWith(['/it/chi-siamo'])]
    #[TestWith(['www.example.com'])]
    #[TestWith(['javascript:alert(1)'])]
    #[TestWith(['999999'])]
    public function anything_else_is_rejected(string $link): void
    {
        $news = $this->news();

        $this->updateLink($news, $link)->assertSessionHasErrors('link');

        $this->assertNull($news->refresh()->link);
    }

    private function updateLink(News $news, string $link): TestResponse
    {
        return $this->post(route('admin_update', ['section' => 'news', 'id' => $news->id]), [
            'title' => $news->title,
            'title_it' => 'Notizia',
            'link' => $link,
        ]);
    }

    private function news(): News
    {
        $news = News::factory()->create(['link' => null]);
        $translation = new NewsTranslation;
        $translation->news_id = $news->id;
        $translation->locale = 'it';
        $translation->title = 'Notizia';
        $translation->created_by = $this->adminUser->id;
        $translation->update_by = $this->adminUser->id;
        $translation->save();

        return $news;
    }
}
