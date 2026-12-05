<?php

namespace Tests\Unit;

use App\eraCms\Domain\SocialAccount\Action\CreateUserAction;
use App\Models\User;
use Laravel\Socialite\Two\User as SocialiteUser;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateSocialUserTest extends TestCase
{
    #[Test]
    public function a_new_google_user_receives_the_given_name_and_family_name_from_the_provider(): void
    {
        $profile = SocialiteUser::fake([
            'name' => 'Ada Lovelace',
            'given_name' => 'Ada',
            'family_name' => 'Lovelace',
            'email' => 'ada@example.com',
        ]);
        // Inspect the mapped account before Eloquent inserts it.
        User::creating(fn (): bool => false);

        $user = new CreateUserAction()->handle($profile, 'google');

        $this->assertSame('Ada', $user->firstname);
        $this->assertSame('Lovelace', $user->lastname);
        $this->assertSame('ada@example.com', $user->email);
    }
}
