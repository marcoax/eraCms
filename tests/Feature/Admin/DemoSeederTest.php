<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Order;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        Storage::fake('images_cache');
        Storage::disk('media')->put('images/placeholder.png', UploadedFile::fake()->image('placeholder.png')->getContent());
    }

    #[Test]
    public function thirty_examples_are_visible_through_the_english_list_join_at_both_page_sizes(): void
    {
        config(['eraCms.demo.password_hash' => Hash::make('Demo-test-password')]);
        Http::preventStrayRequests();
        Mail::fake();
        Notification::fake();
        $this->seed(DemoSeeder::class);
        $admin = AdminUser::where('email', 'su@demo.example.test')->firstOrFail();
        $this->actingAs($admin, 'admin');

        foreach ([25 => [25, 5], 5 => [5, 5, 5, 5, 5, 5]] as $size => $counts) {
            $ids = [];
            foreach ($counts as $index => $count) {
                $response = $this->getJson(route('admin_list_data', ['section' => 'examples', 'per_page' => $size, 'page' => $index + 1]));
                $response->assertOk()->assertJsonPath('data.pagination.total', 30)->assertJsonCount($count, 'data.rows');
                $ids = [...$ids, ...array_column($response->json('data.rows'), 'id')];
            }
            $this->assertCount(30, array_unique($ids));
        }

        foreach (Example::all() as $example) {
            $this->assertSame($example->id, $example->article_id);
            $this->assertNotNull($example->article->translate('en'));
            $this->assertNotNull($example->article_2->translate('en'));
            $this->assertCount(2, $example->translations);
            $this->assertCount(2, $example->articles);
        }
        foreach (['su', 'admin', 'user'] as $role) {
            $identity = AdminUser::where('email', $role.'@demo.example.test')->firstOrFail();
            $this->assertTrue($identity->hasRole($role));
            $this->assertTrue(Hash::check('Demo-test-password', $identity->password));
        }
        $this->assertDatabaseCount('articles', 30);
        $this->assertDatabaseCount('hpsliders', 2);
        $this->assertDatabaseCount('discounts', 2);
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('products', 1);
        foreach (Order::all() as $order) {
            $line = $order->order_items()->sole();
            $this->assertSame($order->user_id, $order->cart->user_id);
            $this->assertSame(1, $line->quantity);
            $this->assertSame($line->product_id, $order->cart->cart_items()->sole()->product_id);
            $this->assertSame(100.0, (float) $line->total_price);
            $this->assertSame(100.0, (float) $order->products_cost);
            $this->assertSame(5.0, (float) $order->shipping_cost);
            $this->assertSame(105.0, (float) $order->total_cost);
        }
        $this->assertDatabaseCount('examples', 30);
        $this->assertSame(23, Example::where('is_active', true)->count());
        $this->assertSame(3, Example::distinct()->count('color'));
        foreach (['articles' => 30, 'hpsliders' => 2, 'discounts' => 2, 'orders' => 2] as $section => $total) {
            $this->getJson(route('admin_list_data', ['section' => $section]))->assertOk()->assertJsonPath('data.pagination.total', $total);
        }
        Mail::assertNothingSent();
        Notification::assertNothingSent();
        Http::assertNothingSent();
    }

    #[Test]
    public function example_sections_are_reserved_for_super_users_and_fixtures_support_search_and_sorting(): void
    {
        config(['eraCms.demo.password_hash' => Hash::make('Demo-test-password')]);
        $this->seed(DemoSeeder::class);

        foreach (['admin', 'user'] as $role) {
            $this->actingAs(AdminUser::where('email', $role.'@demo.example.test')->firstOrFail(), 'admin');
            foreach (['examples', 'custom_resources'] as $section) {
                $this->getJson(route('admin_list_data', ['section' => $section]))->assertRedirect(admin_resolve_path());
            }
        }

        $this->actingAs(AdminUser::where('email', 'su@demo.example.test')->firstOrFail(), 'admin');
        $this->getJson(route('admin_list_data', ['section' => 'custom_resources']))->assertOk();
        foreach ([['title' => 'Orchard'], ['title' => 'not-present'], ['sort' => '30']] as $index => $filter) {
            $this->getJson(route('admin_list_data', ['section' => 'examples'] + $filter))->assertOk()
                ->assertJsonPath('data.pagination.total', [10, 0, 1][$index]);
        }
        $ids = array_column($this->getJson(route('admin_list_data', ['section' => 'examples', 'orderBy' => 'sort', 'orderType' => 'asc']))->assertOk()->json('data.rows'), 'id');
        $this->assertSame('30', $ids[0]);
        $this->assertSame('6', end($ids));
    }
}
