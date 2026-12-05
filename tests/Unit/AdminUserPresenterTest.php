<?php

namespace Tests\Unit;

use App\Models\AdminUser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUserPresenterTest extends TestCase
{
    /**
     * @return array<string, array{array<string, string|null>, string}>
     */
    public static function names(): array
    {
        return [
            'first and last name' => [['first_name' => 'marco', 'last_name' => 'asperti'], 'MA'],
            'accented initials' => [['first_name' => 'élodie', 'last_name' => 'Ørsted'], 'ÉØ'],
            'no last name' => [['first_name' => 'Marco', 'last_name' => null], 'M'],
        ];
    }

    /**
     * @param  array<string, string|null>  $attributes
     */
    #[Test]
    #[DataProvider('names')]
    public function the_avatar_initials_come_from_first_and_last_name(array $attributes, string $initials): void
    {
        $user = AdminUser::make();
        $user->setRawAttributes($attributes);

        $this->assertSame($initials, $user->initials);
    }
}
