<?php

namespace Tests;

use App\Models\Discount;
use App\Models\News;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeGroupType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Setup the test environment.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateFileCache();
        $this->silenceStoreLog();
        if ($this->websiteRequestUri === null) {
            App::setLocale('en');
        }
        $this->withoutVite();
    }

    /**
     * `Cachable` models cache on the `file` store whatever the default driver, so
     * without this the suite writes factory rows into the local site's cache and
     * flushes it on every run.
     */
    private function isolateFileCache(): void
    {
        config(['cache.stores.file.path' => storage_path('framework/cache/testing')]);
        Cache::forgetDriver('file');
    }

    /**
     * The `store` channel writes the PayPal log checked against real payments,
     * so the suite must not append fake transactions to it.
     */
    private function silenceStoreLog(): void
    {
        config(['logging.channels.store' => config('logging.channels.null')]);
    }

    protected function createNews(array $parameters = []): Model
    {
        return News::factory()->create();
    }

    /**
     * Define environment setup.
     */
    public function getAdminEnvironmentSetUp()
    {
        // $app['config']->set('translatable.locales', ['en', 'it']);
        // $app['config']->set('app.locales', ['en', 'it']);

        return config('eraCms.admin.list.section');
    }

    public function getAdminOptionSetUp(): array
    {
        // $app['config']->set('translatable.locales', ['en', 'it']);
        // $app['config']->set('app.locales', ['en', 'it']);

        return config('eraCms.admin.option');
    }

    public function setStoreStatus($enabled = true)
    {
        app()['config']->set('eraCms.capabilities.store', $enabled);
    }

    public function createAttributeGroup($names, $sort)
    {
        $attribute_group = ProductAttributeGroup::factory()->create([
            'type_id' => 1,
            'sort' => $sort,
        ]);

        foreach ($names as $locale => $name) {
            $attribute_group->translateOrNew($locale)->name = $name;
        }

        $attribute_group->save();

        return $attribute_group;
    }

    public function createAttribute($names, $attribute_group, $color = null)
    {
        $attribute = ProductAttribute::create([
            'product_attribute_group_id' => $attribute_group->id,
            'color' => $color,
        ]);

        // Loop each name ('locale' => 'name').
        foreach ($names as $locale => $name) {
            $attribute->translateOrNew($locale)->name = $name;
        }

        $attribute->save();

        return $attribute;
    }

    public function createAttributeGroupType()
    {
        $textField = ProductAttributeGroupType::create([
            'code' => 'text',
        ]);

        $textField->translateOrNew('en')->title = 'Text field';
        $textField->translateOrNew('it')->title = 'Campo di testo';

        $textField->save();

        return $textField;
    }

    protected function createCoupon($data = [])
    {
        Discount::factory()->create($data);
    }
}
