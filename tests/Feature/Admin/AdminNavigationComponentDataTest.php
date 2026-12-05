<?php

namespace Tests\Feature\Admin;

use App\eraCms\Admin\AdminToolComponent;
use App\eraCms\Admin\DashBoardComponent;
use App\eraCms\Admin\NavBarComponent;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminNavigationComponentDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('eraCms.admin.list.groups', ['cms' => ['label' => 'admin.label.cms_group']]);
        Config::set('eraCms.admin.list.section', [
            'articles' => [
                'model' => 'Article',
                'title' => 'Pages',
                'icon' => 'newspaper',
                'section' => 'cms',
                'total' => 'id',
                'actions' => ['create' => true],
                'menu' => [
                    'home' => true,
                    'top-bar' => [
                        'show' => true,
                        'group' => true,
                        'submodel' => [
                            'subpages' => ['title' => 'Sub pages', 'icon' => 'file'],
                            'secretpages' => ['title' => 'Secret pages', 'icon' => 'lock', 'roles' => ['su']],
                        ],
                    ],
                    'tool' => ['show' => true, 'order' => 2],
                ],
            ],
            'docs' => [
                'model' => 'Article',
                'extra_url' => 'https://example.test/docs',
                'title' => 'Docs',
                'icon' => 'book',
                'target_url' => '_blank',
                'roles' => ['su'],
                'menu' => [
                    'home' => true,
                    'top-bar' => ['show' => true],
                    'tool' => ['show' => true, 'order' => 1],
                ],
            ],
            'guide' => [
                'title' => 'api_docs.title',
                'icon' => 'book-open',
                'route' => 'admin_api_docs',
                'visible_if' => 'canHoldApiTokens',
                'menu' => [
                    'home' => false,
                    'top-bar' => ['show' => true],
                ],
            ],
            'restricted' => [
                'model' => 'Article',
                'title' => 'Restricted',
                'icon' => 'lock',
                'roles' => ['nobody'],
                'menu' => [
                    'home' => true,
                    'top-bar' => ['show' => true],
                    'tool' => ['show' => true, 'order' => 0],
                ],
            ],
        ]);

        $this->actingAs($this->createAdminUserWithRole('su'), 'admin');
    }

    #[Test]
    public function the_dashboard_lists_the_visible_sections_in_config_order(): void
    {
        Article::factory()->count(2)->create();

        $data = (new DashBoardComponent(Request::create('/')))->getData()->all();

        $this->assertSame(['Website', 'Pages', 'Docs'], array_column($data, 'title'));
        $this->assertArrayNotHasKey('pills', $data[0]);
        $this->assertSame([2, 2], array_column($data, 'pills'));
        $this->assertSame(['See website', 'cms', 'cms'], array_column($data, 'section'));
        $this->assertSame(
            ['https://example.test/docs', '_blank'],
            [$data[2]['url'], $data[2]['target']],
        );
        $this->assertNotNull($data[1]['total']);
        $this->assertNull($data[2]['total']);
    }

    #[Test]
    public function the_dashboard_falls_back_to_the_cms_group_for_a_blank_section(): void
    {
        Config::set('eraCms.admin.list.section.docs.section', ' ');

        $data = new DashBoardComponent(Request::create('/'))->getData()->all();

        $this->assertSame(['See website', 'cms', 'cms'], array_column($data, 'section'));
    }

    #[Test]
    public function the_dashboard_lists_its_groups_in_config_order(): void
    {
        $this->useListFixture();

        $cards = collect($this->getJson(route('admin.api.dashboard'))->assertOk()->json('data'));

        $this->assertSame(['See website', 'cms', 'shop', 'users', 'communications', 'example'], $cards->pluck('section')->unique()->values()->all());
        $this->assertSame(['Cms', 'Shop', 'Users', 'Communications', 'Examples'], $cards->where('section', '!=', 'See website')->pluck('sectionTitle')->unique()->values()->all());
        $this->assertSame([
            'cms' => ['Article', 'News', 'Project'],
            'shop' => ['Product', 'Order', 'Discount', 'PaymentMethod'],
            'users' => ['User', 'Company'],
            'communications' => ['Contact', 'Newsletter'],
            'example' => ['Example'],
        ], $cards->where('section', '!=', 'See website')->groupBy('section')->map->pluck('model')->toArray());
    }

    #[Test]
    public function the_navbar_lists_the_visible_sections_with_their_submenu(): void
    {
        Config::set('eraCms.admin.list.section.guide.extra_url', 'https://example.test/alternate-guide');
        Config::set('eraCms.admin.list.section.articles.route', false);
        Config::set('eraCms.admin.list.section.articles.extra_url', false);

        $data = (new NavBarComponent(Request::create('/')))->getData()->all();

        $this->assertSame(['Pages', 'Docs', 'API documentation'], array_column($data, 'title'));
        $this->assertSame(['fas fa-newspaper', 'fas fa-book', 'fas fa-book-open'], array_column($data, 'iconClass'));
        $this->assertSame(['Cms', '', ''], array_column($data, 'sectionTitle'));
        $this->assertSame([
            route('admin_list', ['section' => 'articles']),
            'https://example.test/docs',
            route('admin_api_docs'),
        ], array_column($data, 'url'));
        $this->assertSame(['Sub pages', 'Secret pages'], $data[0]['submenu']->pluck('title')->all());
        $this->assertSame([], $data[1]['submenu']->all());
    }

    #[Test]
    public function the_sidebar_groups_cms_and_lists_products_before_orders(): void
    {
        $this->useListFixture();

        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));

        $this->assertSame(['articles', 'projects', 'products', 'orders', 'users', 'companies', 'contacts', 'examples', 'api_docs'], $menu->pluck('section')->all());

        $cms = $menu->firstWhere('section', 'articles');
        $cmsLinks = [$cms, ...$cms['submenu']];
        $this->assertSame(['articles', 'news', 'tags'], array_column($cmsLinks, 'section'));
        $this->assertSame(ma_get_admin_section_url('/list', 'articles'), $cms['url']);
        $this->assertSame('Cms', $cms['sectionTitle']);
        $this->assertArrayNotHasKey('startClosed', $cms);
        $this->assertSame([
            ma_get_admin_section_url('/list', 'news'),
            ma_get_admin_section_url('/list', 'tags'),
        ], array_column($cms['submenu'], 'url'));

        $products = $menu->firstWhere('section', 'products');
        $this->assertSame(['products', 'categories', 'productattributes', 'productattributegrouptypes'], array_column([$products, ...$products['submenu']], 'section'));

        $orders = $menu->firstWhere('section', 'orders');
        $this->assertSame('Shop', $orders['sectionTitle']);
        $this->assertSame('Orders', $orders['title']);
        $this->assertSame(['orders', 'discounts', 'paymentmethods'], array_column([$orders, ...$orders['submenu']], 'section'));
    }

    #[Test]
    public function the_store_submenus_keep_their_order_without_super_user_links(): void
    {
        $this->useListFixture();
        $this->actingAs($this->createAdminUserWithRole('admin'), 'admin');

        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));

        $this->assertSame(['categories', 'productattributes'], array_column($menu->firstWhere('section', 'products')['submenu'], 'section'));
        $this->assertSame(['discounts'], array_column($menu->firstWhere('section', 'orders')['submenu'], 'section'));
    }

    #[Test]
    public function the_sidebar_keeps_the_remaining_sections_in_order_for_a_user(): void
    {
        $this->useListFixture();
        $this->actingAs($this->createAdminUserWithRole('user'), 'admin');

        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));

        $this->assertSame(['articles', 'projects', 'products', 'contacts', 'examples'], $menu->pluck('section')->all());
        $this->assertSame(['news', 'tags'], array_column($menu->firstWhere('section', 'articles')['submenu'], 'section'));
        $this->assertSame(['categories'], array_column($menu->firstWhere('section', 'products')['submenu'], 'section'));
    }

    #[Test]
    public function a_hidden_group_leaves_the_dashboard_and_the_sidebar_and_returns_unchanged_when_shown(): void
    {
        $this->useListFixture();
        $shownCards = $this->getJson(route('admin.api.dashboard'))->assertOk()->json('data');
        $shownMenu = $this->getJson(route('admin.api.navbar'))->assertOk()->json('data');
        $this->assertSame(['categories'], array_column(collect($shownMenu)->firstWhere('section', 'projects')['submenu'], 'section'));

        Config::set('eraCms.admin.list.groups.shop.hidden', true);
        $cards = collect($this->getJson(route('admin.api.dashboard'))->assertOk()->json('data'));
        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));

        $this->assertNotContains('shop', $cards->pluck('section')->all());
        $this->assertSame(['articles', 'projects', 'users', 'companies', 'contacts', 'examples', 'api_docs'], $menu->pluck('section')->all());
        $this->assertSame([], $menu->firstWhere('section', 'projects')['submenu']);

        Config::set('eraCms.admin.list.groups.shop.hidden', false);

        $this->assertSame($shownCards, $this->getJson(route('admin.api.dashboard'))->assertOk()->json('data'));
        $this->assertSame($shownMenu, $this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));
    }

    #[Test]
    public function a_hidden_section_leaves_the_dashboard_and_the_sidebar_with_its_submenu_and_as_a_submenu_entry(): void
    {
        $this->useListFixture();
        Config::set('eraCms.admin.list.section.products.hidden', true);
        Config::set('eraCms.admin.list.section.news.hidden', true);

        $cards = collect($this->getJson(route('admin.api.dashboard'))->assertOk()->json('data'));
        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));
        $menuSections = $menu->pluck('section')->merge($menu->pluck('submenu')->flatten(1)->pluck('section'));

        $this->assertNotContains('Product', $cards->pluck('model')->all());
        $this->assertNotContains('News', $cards->pluck('model')->all());
        $this->assertContains('Order', $cards->pluck('model')->all());
        $this->assertNotContains('products', $menuSections->all());
        $this->assertNotContains('productattributes', $menuSections->all());
        $this->assertNotContains('news', $menuSections->all());
        $this->assertContains('orders', $menuSections->all());
        $this->assertSame(['categories'], array_column($menu->firstWhere('section', 'projects')['submenu'], 'section'));
    }

    #[Test]
    public function the_sidebar_groups_contacts_and_newsletters_under_communications(): void
    {
        $this->useListFixture();

        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));
        $group = $menu->firstWhere('sectionTitle', 'Communications');

        $this->assertTrue($group['startClosed']);
        $this->assertSame(['contacts', 'newsletters'], array_column([$group, ...$group['submenu']], 'section'));
        $this->assertSame([], $menu->firstWhere('section', 'users')['submenu']);
    }

    #[Test]
    public function a_sidebar_group_keeps_only_permitted_links_and_is_omitted_when_empty(): void
    {
        $this->useListFixture();
        Config::set('eraCms.admin.list.section.contacts.roles', ['su']);
        $this->actingAs($this->createAdminUserWithRole('admin'), 'admin');

        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));
        $group = $menu->firstWhere('sectionTitle', 'Communications');

        $this->assertSame('newsletters', $group['section']);
        $this->assertTrue($group['startClosed']);
        $this->assertSame([], $group['submenu']);

        Config::set('eraCms.admin.list.section.newsletters.roles', ['su']);
        $menu = collect($this->getJson(route('admin.api.navbar'))->assertOk()->json('data'));

        $this->assertNull($menu->firstWhere('sectionTitle', 'Communications'));
        $this->assertSame([], $menu->whereIn('section', ['contacts', 'newsletters'])->all());
    }

    #[Test]
    public function the_tools_menu_is_sorted_by_its_configured_order(): void
    {
        $data = (new AdminToolComponent(Request::create('/')))->getData()->all();

        $this->assertSame(['Docs', 'Pages'], array_column($data, 'title'));
        $this->assertSame(['book', 'newspaper'], array_column($data, 'icon'));
    }

    #[Test]
    public function the_navbar_hides_the_sections_and_the_submenu_items_the_user_cannot_view(): void
    {
        $this->actingAs($this->createAdminUserWithRole('editor'), 'admin');

        $data = (new NavBarComponent(Request::create('/')))->getData()->all();

        $this->assertSame(['Pages'], array_column($data, 'title'));
        $this->assertSame(['Sub pages'], $data[0]['submenu']->pluck('title')->all());
    }

    #[Test]
    public function a_submenu_entry_follows_the_roles_of_its_own_section_not_of_its_copy(): void
    {
        Config::set('eraCms.admin.list.section.subpages', ['model' => 'Article', 'title' => 'Sub pages', 'icon' => 'file', 'roles' => ['su']]);
        $this->actingAs($this->createAdminUserWithRole('editor'), 'admin');

        $data = (new NavBarComponent(Request::create('/')))->getData()->all();

        $this->assertSame([], $data[0]['submenu']->all());
    }

    #[Test]
    public function a_submenu_entry_takes_its_title_and_icon_from_its_own_section(): void
    {
        Config::set('eraCms.admin.list.section.subpages', ['model' => 'Article', 'title' => 'Child pages', 'icon' => 'asterisk']);
        Config::set('eraCms.admin.list.section.articles.menu.top-bar.submodel.subpages', []);

        $submenu = (new NavBarComponent(Request::create('/')))->getData()->first()['submenu'];

        $this->assertSame(['title' => 'Child pages', 'iconClass' => 'fas fa-asterisk'], collect($submenu->first())->only(['title', 'iconClass'])->all());
    }

    #[Test]
    public function the_navbar_hides_an_entry_whose_visibility_predicate_fails(): void
    {
        Config::set('eraCms.api.routes.admin.enabled', false);

        $data = (new NavBarComponent(Request::create('/')))->getData()->all();

        $this->assertSame(['Pages', 'Docs'], array_column($data, 'title'));
    }

    #[Test]
    public function the_navbar_hides_an_entry_whose_visibility_predicate_is_not_defined(): void
    {
        Config::set('eraCms.admin.list.section.guide.visible_if', 'notAPredicate');

        $data = (new NavBarComponent(Request::create('/')))->getData()->all();

        $this->assertSame(['Pages', 'Docs'], array_column($data, 'title'));
    }

    #[Test]
    public function a_title_matching_a_translation_group_is_shown_as_written(): void
    {
        $label = (new NavBarComponent(Request::create('/')))->getLabel('unknown', ['title' => 'media']);

        $this->assertSame('media', $label);
    }

    /**
     * Replaces the admin list with the trimmed one in tests/Fixtures/Admin, so the assertions do not
     * follow what an installation shows or hides in the shipped list.php.
     */
    private function useListFixture(): void
    {
        Config::set('eraCms.admin.list', require base_path('tests/Fixtures/Admin/list.php'));
    }

    private function createAdminUserWithRole(string $role): AdminUser
    {
        $adminUser = AdminUser::factory()->create(['locale' => 'en']);
        $adminUser->roles()->attach(Role::factory()->create([
            'name' => $role,
            'level' => 1,
        ]));

        return $adminUser;
    }
}
