<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAvatarUploadTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function avatar_upload_accepts_filepond_metadata_alongside_a_valid_file(): void
    {
        Storage::fake('users');
        $user = User::factory()->create();

        $this->actingAs($user)->call(
            'POST',
            route('user.avatar-upload'),
            [
                'avatar' => '{"crop":{"aspectRatio":1},"resize":{"size":{"width":200,"height":200}}}',
            ],
            [],
            [
                'avatar' => UploadedFile::fake()->image('avatar.png', 200, 200),
            ],
            ['HTTP_ACCEPT' => 'application/json'],
        )
            ->assertOk()
            ->assertJsonPath('status', 'OK');

        $avatar = $user->fresh()->avatar;

        $this->assertNotNull($avatar);
        Storage::disk('users')->assertExists($avatar);
    }

    #[Test]
    public function avatar_upload_uses_the_image_media_policy(): void
    {
        Storage::fake('users');
        config()->set('eraCms.media.image', [
            'extensions' => ['png'],
            'max_kilobytes' => 512,
            'max_dimension' => 800,
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('user.avatar-upload'), [
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 10, 10),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
        $this->assertEmpty(Storage::disk('users')->allFiles());
    }

    #[Test]
    public function avatar_input_accepts_the_image_policy_formats(): void
    {
        config()->set('eraCms.media.image.extensions', ['png', 'webp']);
        $this->actingAs(User::factory()->create());

        $this->blade('<x-website.users.avatar />')
            ->assertSee('accept="image/png,image/webp"', false);
    }

    #[Test]
    public function avatar_filepond_uses_the_avatar_upload_limits(): void
    {
        config()->set('eraCms.media.avatar', [
            'max_kilobytes' => 500,
            'max_dimension' => 1000,
        ]);
        app()->setLocale('it');
        $this->actingAs(User::factory()->create());

        $this->blade("<x-website.users.avatar />\n@stack('scripts')")
            ->assertSee('Peso max: 500 KB · Dimensioni max: 1000 × 1000 px', false)
            ->assertSee("maxFileSize: '500KB'", false)
            ->assertSee('imageValidateSizeMaxWidth: 1000', false)
            ->assertSee('imageValidateSizeMaxHeight: 1000', false);
    }
}
