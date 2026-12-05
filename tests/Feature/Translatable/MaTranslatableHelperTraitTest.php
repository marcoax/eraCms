<?php

namespace Tests\Feature\Translatable;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MaTranslatableHelperTraitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, array<string>}>
     */
    public static function translationJoins(): array
    {
        return [
            'joinTranslation' => ['joinTranslation', ['en']],
            'translationOrderable' => ['translationOrderable', ['title', 'ASC', 'en']],
        ];
    }

    #[Test]
    #[DataProvider('translationJoins')]
    public function translation_joins_keep_the_model_id_without_an_explicit_select(string $scope, array $arguments): void
    {
        $category = Category::factory()->create(['id' => 10, 'en' => ['title' => 'Alpha']]);
        $category->translate('en')->forceFill(['id' => 100])->save();

        $result = Category::query()->scopes([$scope => $arguments])->firstOrFail();

        $this->assertSame(10, $result->id);
        $this->assertSame('Alpha', $result->title);
    }

    #[Test]
    #[DataProvider('translationJoins')]
    public function translation_joins_preserve_existing_relation_counts(string $scope, array $arguments): void
    {
        $category = Category::factory()->create(['en' => ['title' => 'Alpha']]);
        Product::factory()->count(2)->for($category)->create();

        $result = Category::withCount('products')->scopes([$scope => $arguments])->firstOrFail();

        $this->assertSame(2, $result->products_count);
    }

    #[Test]
    #[DataProvider('translationJoins')]
    public function translation_joins_preserve_an_explicit_select(string $scope, array $arguments): void
    {
        Category::factory()->create(['id' => 10, 'en' => ['title' => 'Alpha']]);

        $result = Category::select('categories.id as category_key')->scopes([$scope => $arguments])->firstOrFail();

        $this->assertSame(['category_key' => 10], $result->getAttributes());
    }
}
