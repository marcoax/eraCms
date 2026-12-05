<?php

namespace Tests\Unit;

use App\eraCms\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TranslatableFallbackTest extends TestCase
{
    #[Test]
    public function a_model_boolean_override_takes_precedence_over_the_configured_fallback(): void
    {
        config()->set('translatable.use_fallback', true);

        $this->assertFalse((new FallbackDisabledModel)->fallbackEnabled());
        $this->assertTrue((new FallbackFromConfigModel)->fallbackEnabled());
    }
}

class FallbackDisabledModel extends Model
{
    use Translatable;

    protected bool $useTranslationFallback = false;

    public function fallbackEnabled(): bool
    {
        return $this->useFallback();
    }
}

class FallbackFromConfigModel extends Model
{
    use Translatable;

    protected ?bool $useTranslationFallback = null;

    public function fallbackEnabled(): bool
    {
        return $this->useFallback();
    }
}
