<?php

namespace Tests\Feature\Store;

use App\eraCms\Domain\Store\Cart\CartStatus;
use App\eraCms\Domain\Store\Order\Action\CreateOrderAction;
use App\eraCms\Domain\Store\StoreHelper;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Country;
use App\Models\Discount;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ShipmentMethod;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/** Store concurrency on an explicit MySQL test database, using independent workers and observed lock waits. */
#[Group('store-concurrency')]
class StoreConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    /**
     * Concurrency tests accept only explicit credentials for a dedicated test database;
     * no DB_URL, ordinary connection or installation credential can be inherited.
     */
    protected function beforeTruncatingDatabase(): void
    {
        $database = getenv('STORE_CONCURRENCY_DATABASE');
        if ($database === false) {
            $this->markTestSkipped('Set STORE_CONCURRENCY_DATABASE and dedicated MySQL credentials to run this group.');
        }
        if (! preg_match('/^eracms_concurrency_test(?:_[a-z0-9]+)?$/D', $database)) {
            throw new RuntimeException('Concurrency tests require an eracms_concurrency_test database.');
        }
        foreach (['HOST', 'PORT', 'USERNAME', 'PASSWORD'] as $key) {
            if (getenv('STORE_CONCURRENCY_'.$key) === false) {
                throw new RuntimeException('Missing explicit STORE_CONCURRENCY_'.$key);
            }
        }
        if (! function_exists('pcntl_fork')) {
            throw new RuntimeException('Concurrency tests require pcntl.');
        }
        config([
            'database.default' => 'store_concurrency',
            'database.connections.store_concurrency' => [
                'driver' => 'mysql',
                'host' => getenv('STORE_CONCURRENCY_HOST'),
                'port' => getenv('STORE_CONCURRENCY_PORT'),
                'database' => $database,
                'username' => getenv('STORE_CONCURRENCY_USERNAME'),
                'password' => getenv('STORE_CONCURRENCY_PASSWORD'),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => false,
                'engine' => 'InnoDB',
            ],
            'eraCms.store.min_order_amount' => 0,
        ]);
        DB::purge('store_concurrency');
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->app && config('database.default') === 'store_concurrency') {
                $this->truncateTablesForAllConnections();
            }
        } finally {
            parent::tearDown();
        }
    }

    #[Test]
    public function competing_placements_capture_once_and_return_the_same_order(): void
    {
        $cart = $this->checkoutCart();
        $total = $cart->quote()->total;
        $results = $this->contend(
            fn (Closure $hold): array => $this->place($cart->id, $total, $hold),
            fn (): array => $this->place($cart->id, $total),
        );

        $this->assertSame($results[0]['order'], $results[1]['order']);
        $this->assertSame([1, 0], array_column($results, 'captures'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame($total, (float) Order::sole()->total_cost);
        $this->assertSame(CartStatus::Sent->value, $cart->fresh()->status);
    }

    #[Test]
    public function competing_carts_cannot_capture_twice_with_a_single_use_coupon(): void
    {
        $first = $this->checkoutCart();
        $second = $this->checkoutCart();
        $discount = Discount::factory()->create(['uses' => 1]);
        $first->addDiscount($discount->code);
        $second->addDiscount($discount->code);
        $total = $first->fresh()->quote()->total;
        $this->assertSame($total, $second->fresh()->quote()->total);
        $results = $this->contend(
            fn (Closure $hold): array => $this->place($first->id, $total, $hold),
            fn (): array => $this->place($second->id, $total),
        );

        $this->assertSame(1, $results[0]['captures']);
        $this->assertSame(0, $results[1]['captures']);
        $this->assertSame(['total' => [__('store.alerts.total_changed')]], $results[1]['errors']);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('orders', ['cart_id' => $first->id, 'discount_code' => $discount->code]);
        $this->assertDatabaseMissing('orders', ['cart_id' => $second->id]);
        $this->assertSame(CartStatus::New->value, $second->fresh()->status);
        $this->assertSame(0, $discount->fresh()->available_display);
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function competing_additions_keep_one_line_and_both_quantities(bool $withVariant): void
    {
        $product = Product::factory()->create(['price' => 20]);
        $variant = $withVariant ? $product->variants()->create(['price' => 10, 'quantity' => 1, 'is_active' => 1]) : null;
        $cart = StoreHelper::cartCreate();
        $request = ['product_id' => $product->id, 'product_variant_id' => $variant?->id];
        $this->contend(
            function (Closure $hold) use ($cart, $request): array {
                StoreHelper::setSessionCart($cart);
                CartItem::created(fn (): mixed => $hold());

                return DB::transaction(function () use ($request): array {
                    StoreHelper::cartItemAdd([...$request, 'quantity' => 2]);

                    return ['added' => 2];
                });
            },
            function () use ($cart, $request): array {
                StoreHelper::setSessionCart($cart);
                StoreHelper::cartItemAdd([...$request, 'quantity' => 1]);

                return ['added' => 1];
            },
        );

        $this->assertDatabaseCount('cart_items', 1);
        $line = $cart->cart_items()->sole();
        $this->assertSame(3, $line->quantity);
        $this->assertSame($variant?->id, $line->product_variant_id);
        $this->assertSame($withVariant ? 30.0 : 60.0, (float) StoreHelper::getCartTotal($cart->fresh()));
    }

    private function checkoutCart(): Cart
    {
        $user = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $user->id, 'country_id' => Country::factory()->create()->id]);
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'shipping_address_id' => $address->id,
            'shipping_method_id' => ShipmentMethod::factory()->create(['fee' => 0])->id,
            'payment_method_id' => PaymentMethod::firstOr(fn (): PaymentMethod => PaymentMethod::factory()->create(['code' => PaymentMethod::PAYPAL]))->id,
        ]);
        $product = Product::factory()->create(['price' => 20]);
        $cart->cart_items()->create(['product_id' => $product->id, 'quantity' => 2]);

        return $cart;
    }

    /**
     * Run the real capture seam and return its cross-process observable outcome, including refusal before capture.
     *
     * @return array<string, mixed>
     */
    private function place(int $cartId, float $total, ?Closure $hold = null): array
    {
        Notification::fake();
        $captures = 0;
        try {
            $order = new CreateOrderAction(Cart::findOrFail($cartId))->execute(quotedTotal: $total, capture: function () use (&$captures, $hold): array {
                $captures++;
                $hold?->__invoke();

                return ['transaction_id' => 'capture-'.getmypid(), 'payment_status' => 'COMPLETED'];
            });

            return ['order' => $order->id, 'captures' => $captures];
        } catch (ValidationException $exception) {
            return ['errors' => $exception->errors(), 'captures' => $captures];
        }
    }

    /**
     * Hold the first transaction until MySQL confirms that the second independent connection is waiting on its lock.
     * Socket messages, bounded reads and lock-state polling establish ordering, rather than elapsed time.
     *
     * @param  Closure(Closure): array<string, mixed>  $first
     * @param  Closure(): array<string, mixed>  $second
     * @return list<array<string, mixed>>
     */
    private function contend(Closure $first, Closure $second): array
    {
        DB::disconnect();
        $workers = [];
        $connections = [];
        try {
            foreach ([$first, $second] as $index => $operation) {
                $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
                if ($sockets === false) {
                    throw new RuntimeException('Cannot create concurrency sockets.');
                }
                $pid = pcntl_fork();
                if ($pid === -1) {
                    throw new RuntimeException('Cannot fork concurrency worker.');
                }
                if ($pid === 0) {
                    fclose($sockets[0]);
                    pcntl_alarm(20);
                    try {
                        DB::purge();
                        DB::statement('SET SESSION innodb_lock_wait_timeout = 10');
                        $this->send($sockets[1], ['connection' => DB::selectOne('SELECT CONNECTION_ID() AS id')->id]);
                        $result = $operation(function () use ($sockets): void {
                            $this->send($sockets[1], ['held' => true]);
                            if ($this->receive($sockets[1]) !== ['release' => true]) {
                                throw new RuntimeException('Missing release signal.');
                            }
                        });
                        $this->send($sockets[1], ['result' => $result]);
                        DB::disconnect();
                        exit(0);
                    } catch (Throwable $exception) {
                        $this->send($sockets[1], ['error' => $exception::class.': '.$exception->getMessage()]);
                        exit(1);
                    }
                }
                fclose($sockets[1]);
                $workers[] = [$pid, $sockets[0]];
                $connection = $this->receive($sockets[0]);
                $this->assertArrayHasKey('connection', $connection);
                $this->assertNotContains($connection['connection'], $connections);
                $connections[] = $connection['connection'];
                if ($index === 0) {
                    $this->assertSame(['held' => true], $this->receive($sockets[0]));
                    DB::disconnect();
                } else {
                    $deadline = microtime(true) + 10;
                    do {
                        $readable = [$sockets[0]];
                        $write = $except = [];
                        if (stream_select($readable, $write, $except, 0) > 0) {
                            throw new RuntimeException('Second worker did not wait: '.json_encode($this->receive($sockets[0])));
                        }
                        $waiting = DB::selectOne('SELECT COUNT(*) AS count FROM performance_schema.data_lock_waits AS waits JOIN performance_schema.threads AS threads ON threads.THREAD_ID = waits.REQUESTING_THREAD_ID JOIN information_schema.innodb_trx AS blocker ON blocker.trx_id = waits.BLOCKING_ENGINE_TRANSACTION_ID WHERE threads.PROCESSLIST_ID = ? AND blocker.trx_mysql_thread_id = ?', [$connection['connection'], $connections[0]])->count;
                        if ($waiting) {
                            break;
                        }
                        usleep(10000);
                    } while (microtime(true) < $deadline);
                    $this->assertGreaterThan(0, (int) $waiting, 'The second connection never waited on the first transaction lock.');
                    $this->send($workers[0][1], ['release' => true]);
                }
            }
            $results = [];
            foreach ($workers as [$pid, $socket]) {
                $message = $this->receive($socket);
                $this->assertArrayHasKey('result', $message, json_encode($message));
                $results[] = $message['result'];
                pcntl_waitpid($pid, $status);
                $this->assertSame(0, pcntl_wexitstatus($status));
            }

            return $results;
        } finally {
            foreach ($workers as [$pid, $socket]) {
                if (pcntl_waitpid($pid, $status, WNOHANG) === 0) {
                    posix_kill($pid, SIGKILL);
                    pcntl_waitpid($pid, $status);
                }
                fclose($socket);
            }
            DB::purge();
        }
    }

    /** @param resource $socket */
    private function send($socket, array $message): void
    {
        fwrite($socket, json_encode($message, JSON_THROW_ON_ERROR)."\n");
    }

    /**
     * @param  resource  $socket
     * @return array<string, mixed>
     */
    private function receive($socket): array
    {
        stream_set_timeout($socket, 15);
        $line = fgets($socket);
        if ($line === false) {
            throw new RuntimeException('Concurrency worker timed out or exited without a response.');
        }

        return json_decode($line, true, flags: JSON_THROW_ON_ERROR);
    }
}
