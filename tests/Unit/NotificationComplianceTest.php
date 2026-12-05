<?php

namespace Tests\Unit;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Locks the mail notification surface.
 *
 * The notifications in App\eraCms\Domain\*\Notifications all do the same thing
 * through the same shape, so the shape is enforced here rather than by review:
 * a new notification that drifts fails this test instead of shipping.
 */
class NotificationComplianceTest extends TestCase
{
    /**
     * Every concrete Notification subclass the application declares.
     *
     * @return array<string, array{class-string<Notification>}>
     */
    public static function notifications(): array
    {
        /** @var array<class-string, string> $classmap */
        $classmap = require dirname(__DIR__, 2).'/vendor/composer/autoload_classmap.php';

        $notifications = [];

        foreach (array_keys($classmap) as $class) {
            if (! str_starts_with($class, 'App\\')) {
                continue;
            }

            if (! is_subclass_of($class, Notification::class)) {
                continue;
            }

            if ((new ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $notifications[$class] = [$class];
        }

        return $notifications;
    }

    #[DataProvider('notifications')]
    public function test_every_notification_is_named_with_the_notification_suffix(string $notification): void
    {
        $this->assertStringEndsWith(
            'Notification',
            (new ReflectionClass($notification))->getShortName(),
            "{$notification} must be suffixed with Notification, so a use statement cannot be mistaken for a FormRequest"
        );
    }

    #[DataProvider('notifications')]
    public function test_every_notification_declares_the_same_channel_signature(string $notification): void
    {
        $via = (new ReflectionClass($notification))->getMethod('via');

        $this->assertSame('array', (string) $via->getReturnType(), "{$notification}::via() must declare an array return type");
        $this->assertCount(1, $via->getParameters(), "{$notification}::via() must accept \$notifiable");

        $parameter = $via->getParameters()[0];

        $this->assertSame('notifiable', $parameter->getName(), "{$notification}::via() must name its parameter \$notifiable");
        $this->assertSame('mixed', (string) $parameter->getType(), "{$notification}::via() must type \$notifiable as mixed");
    }

    #[DataProvider('notifications')]
    public function test_every_notification_declares_the_same_mail_signature(string $notification): void
    {
        $toMail = (new ReflectionClass($notification))->getMethod('toMail');

        $this->assertSame('Illuminate\Notifications\Messages\MailMessage', (string) $toMail->getReturnType(), "{$notification}::toMail() must declare a MailMessage return type");
        $this->assertCount(1, $toMail->getParameters(), "{$notification}::toMail() must accept \$notifiable");

        $parameter = $toMail->getParameters()[0];

        $this->assertSame('notifiable', $parameter->getName(), "{$notification}::toMail() must name its parameter \$notifiable");
        $this->assertSame('mixed', (string) $parameter->getType(), "{$notification}::toMail() must type \$notifiable as mixed");
    }

    #[DataProvider('notifications')]
    public function test_every_notification_promotes_its_constructor_properties_as_public(string $notification): void
    {
        $reflection = new ReflectionClass($notification);
        $constructor = $reflection->getConstructor();

        if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
            $this->assertEmpty(
                $reflection->getProperties(),
                "{$notification} declares properties without a constructor to promote them from"
            );

            return;
        }

        foreach ($constructor->getParameters() as $parameter) {
            $this->assertTrue(
                $parameter->isPromoted(),
                "{$notification}::__construct() must promote \${$parameter->getName()} instead of assigning it"
            );

            $this->assertTrue(
                $reflection->getProperty($parameter->getName())->isPublic(),
                "{$notification}::\${$parameter->getName()} must be public, like every other notification property"
            );

            $this->assertInstanceOf(
                ReflectionNamedType::class,
                $parameter->getType(),
                "{$notification}::__construct() must type \${$parameter->getName()}"
            );
        }
    }

    #[DataProvider('notifications')]
    public function test_every_notification_is_queued(string $notification): void
    {
        $reflection = new ReflectionClass($notification);

        $this->assertTrue(
            $reflection->implementsInterface(ShouldQueue::class),
            "{$notification} must implement ShouldQueue: every notification is queued, so the connection alone decides whether it is dispatched in-process or handed to a worker"
        );

        $this->assertContains(
            Queueable::class,
            array_keys($reflection->getTraits()),
            "{$notification} must use the Queueable trait, which ShouldQueue relies on for connection, queue and delay"
        );
    }

    #[DataProvider('notifications')]
    public function test_no_notification_keeps_a_dead_database_representation(string $notification): void
    {
        $reflection = new ReflectionClass($notification);

        if (! $reflection->hasMethod('toArray')) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->assertContains(
            'database',
            (new $notification(...$this->argumentsFor($reflection)))->via(null),
            "{$notification}::toArray() is never invoked because via() does not declare the database channel"
        );
    }

    /**
     * @param  ReflectionClass<Notification>  $reflection
     * @return array<int, mixed>
     */
    private function argumentsFor(ReflectionClass $reflection): array
    {
        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return [];
        }

        return array_map(
            fn ($parameter) => $parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null,
            $constructor->getParameters()
        );
    }
}
