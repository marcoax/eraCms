<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminSeoFieldTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->adminConfigList = $this->getAdminEnvironmentSetUp();
    }

    #[Test]
    public function validate_if_model_has_seo_fields()
    {
        foreach ($this->adminConfigList as $key => $item) {
            // verify if a given model as set showSeo attribute in config('eraCms.admin.list.section')
            if (data_get($item, 'showSeo')) {
                $modelClass = getModelFromString($item['model']);
                $model = new $modelClass;

                $this->assertArrayHasKey(
                    'seo_title',
                    $model->getFieldSpec(),
                    "[{$key}] enables showSeo but {$item['model']} has no seo_title in its field spec.",
                );
            }
        }
    }
}
