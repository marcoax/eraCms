<?php

namespace Database\Seeders;

use App\eraCms\Domain\Store\Order\Action\CreateOrderItemAction;
use App\eraCms\Domain\Store\PriceRules\Service\PriceRuleReductions;
use App\Models\Address;
use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Country;
use App\Models\Discount;
use App\Models\Example;
use App\Models\HpSlider;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

/** Deterministic synthetic demo data; never seed an installation's working database. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $testing = app()->environment('testing') && config('database.default') === 'sqlite'
            && config('database.connections.sqlite.database') === ':memory:';
        if (! $testing && (! app()->environment('demo')
            || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== base_path('storage/demo/demo.sqlite'))) {
            throw new RuntimeException('Demo fixtures require the isolated demo database.');
        }
        if (password_get_info((string) config('eraCms.demo.password_hash'))['algoName'] !== 'bcrypt') {
            throw new RuntimeException('Set DEMO_PASSWORD_HASH to a bcrypt hash in .env.demo.');
        }

        fake()->seed(906);
        Carbon::withTestNow(config('eraCms.demo.timestamp'), fn () => $this->seedFixtures());
    }

    private function seedFixtures(): void
    {
        $passwordHash = config('eraCms.demo.password_hash');
        foreach (['su' => 1, 'admin' => 2, 'user' => 3] as $name => $level) {
            $role = Role::factory()->create(['name' => $name, 'display_name' => ucfirst($name), 'level' => $level]);
            $admin = AdminUser::factory()->make([
                'first_name' => 'Demo', 'last_name' => ucfirst($name), 'locale' => 'en',
                'email' => $name.'@'.config('eraCms.demo.email_domain'), 'remember_token' => null,
            ]);
            $admin->setRawAttributes([...$admin->getAttributes(), 'password' => $passwordHash]);
            $admin->save();
            $admin->roles()->attach($role);
        }

        $articles = [];
        foreach (range(1, 30) as $number) {
            $title = config('eraCms.demo.article_titles')[($number - 1) % 3].sprintf(' %02d', $number);
            $article = Article::factory()->create([
                'id' => $number, 'domain' => 'demo', 'title' => $title, 'slug' => Str::slug($title),
                'sort' => $number, 'is_active' => 1, 'parent_id' => $number === 1 ? null : 1,
                'description' => 'Synthetic article for list comparison.',
            ]);
            $this->translate($article, ['title' => $title, 'slug' => Str::slug($title), 'description' => 'Synthetic article for list comparison.']);
            $articles[] = $article;
        }

        foreach (range(1, 30) as $number) {
            $group = ($number - 1) % 3;
            $title = config('eraCms.demo.example_groups')[$group].sprintf(' example %02d', $number);
            // The baseline list joins article_translations.article_id to examples.id, not article_id.
            $example = Example::factory()->create([
                'id' => $number, 'title' => $title, 'slug' => Str::slug($title),
                'description' => 'Synthetic list comparison record '.$number,
                'description_2' => '<p>Demo content '.$number.'</p>',
                'date' => sprintf('2026-01-%02d', $number),
                'date_start' => '2026-01-01', 'date_end' => '2026-02-28', 'time' => '12:30:00',
                'lat' => '45.6123100', 'lng' => '9.6941870',
                'sort' => 31 - $number, 'is_active' => $number % 4 !== 0,
                'color' => config('eraCms.demo.colors')[$group],
                'article_id' => $articles[$number - 1]->id,
                'article_2_id' => $articles[($group + 1) % 3]->id,
                'article_3_id' => $articles[0]->id,
                'image' => 'demo.png', 'doc' => null,
            ]);
            $this->translate($example, ['title' => $title, 'slug' => Str::slug($title), 'description' => 'Synthetic list comparison record '.$number]);
            $example->articles()->attach([$articles[$number - 1]->id, $articles[($group + 1) % 3]->id]);
        }

        foreach ([1, 2] as $number) {
            $slider = HpSlider::factory()->create([
                'title' => 'Demo slide '.$number, 'description' => 'Synthetic slide '.$number,
                'icon' => null, 'image' => 'demo.png', 'link' => '/', 'sort' => $number,
                'btn_title' => 'Demo link', 'is_active' => $number === 1,
            ]);
            $this->translate($slider, ['title' => 'Demo slide '.$number, 'description' => 'Synthetic slide '.$number, 'link' => '/', 'btn_title' => 'Demo link']);
            Discount::factory()->create(['code' => 'DEMO'.$number, 'type' => $number === 1 ? 'amount' : 'percentage', 'amount' => $number === 1 ? 10 : 15]);
        }

        Setting::factory()->create(['key' => 'newsletter_add_welcome_coupon', 'value' => '0', 'description' => 'Enable welcome coupon', 'domain' => 'newsletter']);
        Setting::factory()->create(['key' => 'newsletter_coupon_discount_amount', 'value' => '10', 'description' => 'Welcome discount amount', 'domain' => 'newsletter']);

        $user = User::factory()->make([
            'firstname' => 'Demo', 'lastname' => 'Customer', 'company_name' => 'Demo',
            'email' => 'customer@'.config('eraCms.demo.email_domain'), 'remember_token' => null,
        ]);
        $user->setRawAttributes([...$user->getAttributes(), 'password' => $passwordHash]);
        $user->save();
        $country = Country::factory()->create(['name' => 'Italy', 'iso_code' => 'IT']);
        $address = Address::factory()->for($user)->for($country)->create(['street' => '1 Demo Street', 'zip_code' => '24100', 'city' => 'Bergamo']);
        $method = PaymentMethod::factory()->create(['title' => 'Demo manual payment', 'code' => 'demo', 'fee' => 0, 'is_active' => 1]);
        $product = Product::factory()->create([
            'code' => 'DEMO-PRODUCT', 'title' => 'Demo product', 'slug' => 'demo-product',
            'description' => 'Synthetic order line product', 'category_id' => null,
            'sort' => 1, 'price' => 100, 'full_price' => 100,
        ]);
        $this->translate($product, ['title' => 'Demo product', 'slug' => 'demo-product', 'description' => 'Synthetic order line product']);
        foreach ([1, 2] as $number) {
            $status = OrderStatus::factory()->create(['title' => $number === 1 ? 'Pending' : 'Sent', 'description' => 'Synthetic order status', 'sort' => $number, 'is_active' => 1]);
            $this->translate($status, ['title' => $number === 1 ? 'Pending' : 'Sent', 'description' => 'Synthetic order status']);
            $cart = Cart::factory()->for($user)->create(['token' => 'demo-cart-'.$number]);
            $cartItem = CartItem::factory()->for($cart)->for($product)->create(['quantity' => 1]);
            $order = Order::factory()->for($user)->create([
                'id' => sprintf('00000000-0000-4000-8000-%012d', $number),
                'reference' => 'DEMO-00'.$number, 'token' => 'demo-order-'.$number,
                'cart_id' => $cart->id, 'billing_address_id' => $address->id, 'shipping_address_id' => $address->id,
                'billing_formatted_address' => 'Demo Customer, 1 Demo Street, Bergamo, Italy',
                'shipping_formatted_address' => 'Demo Customer, 1 Demo Street, Bergamo, Italy',
                'status_id' => $status->id, 'products_cost' => 100, 'shipping_cost' => 5, 'total_cost' => 105,
            ]);
            $line = new CreateOrderItemAction($order, $cartItem, PriceRuleReductions::of($cart->cart_items))->execute();
            $line->id = sprintf('00000000-0000-4000-a000-%012d', $number);
            $line->save();
            $payment = Payment::factory()->create([
                'id' => sprintf('00000000-0000-4000-9000-%012d', $number),
                'order_id' => $order->id, 'payment_method_id' => $method->id,
                'code' => 'demo-payment-'.$number, 'transaction' => 'demo-transaction-'.$number,
                'notes' => 'Synthetic payment; no gateway', 'is_paid' => $number === 2,
            ]);
            $order->update(['payment_id' => $payment->id]);
        }
    }

    /** @param array<string, string> $attributes */
    private function translate(Model $model, array $attributes): void
    {
        foreach (config('eraCms.demo.locales') as $locale) {
            $model->translateOrNew($locale)->fill($attributes);
        }
        $model->save();
    }
}
