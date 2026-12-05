<?php

namespace Tests\Unit\Admin;

use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Searchable\WithRelationService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminWithRelationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->adminConfigList = $this->getAdminEnvironmentSetUp();
    }

    #[Test]
    public function if_no_relation_its_present_nothing_will_be_added()
    {
        $config = $this->adminConfigList['socials'];
        $relation = (new WithRelationService(AdminSectionConfig::fromArray($config)))->handle('relation');

        $this->assertEquals([], $relation);
    }

    #[Test]
    public function relations_merge_explicit_and_field_relations_without_duplicates_or_empty_values(): void
    {
        $section = AdminSectionConfig::fromArray([
            'withRelation' => ['translations', 'parent.translations', 'parent', ''],
            'field' => [
                'parent' => ['type' => 'relation', 'relation' => 'parent'],
                'owner' => ['type' => 'relation', 'relation' => 'owner', 'roles' => ['unavailable-role']],
                'missing' => ['type' => 'relation'],
                'image' => ['type' => 'relation_image', 'relation' => 'media'],
            ],
        ]);

        $relations = (new WithRelationService($section))->handle('relation');

        $this->assertSame(['translations', 'parent.translations', 'parent', 'owner'], array_values($relations));
    }
}
