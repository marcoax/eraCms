<?php

namespace Tests\Unit;

use App\eraCms\Optionable\HasListableTrait;
use App\Models\Province;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListableTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_listable_model_exposes_its_declared_key_and_label_ordered_by_label(): void
    {
        Province::factory()->create(['code' => 'ZZ', 'title' => 'Zeta']);
        Province::factory()->create(['code' => 'AA', 'title' => 'Alfa']);

        $options = Province::list()->get();

        $this->assertSame(['AA', 'ZZ'], $options->pluck('idListable')->all());
        $this->assertSame(['Alfa', 'Zeta'], $options->pluck('labelListable')->all());
    }

    #[Test]
    public function a_model_using_the_trait_without_the_attribute_is_rejected(): void
    {
        $model = new class extends Model
        {
            use HasListableTrait;

            protected $table = 'provinces';
        };

        $this->expectException(LogicException::class);

        $model->newQuery()->list();
    }
}
