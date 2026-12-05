<?php

namespace Tests\Unit\Console\Commands\Support;

use App\Console\Commands\Support\DashboardGroupsFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DashboardGroupsFileTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sys_get_temp_dir().'/eracms_list_'.uniqid().'.php';
    }

    protected function tearDown(): void
    {
        @unlink($this->path);

        parent::tearDown();
    }

    #[Test]
    public function it_hides_the_real_group_and_leaves_a_commented_out_example_untouched(): void
    {
        $this->writeList("<?php\n\nreturn [\n    /*\n    'groups' => [\n        'shop' => ['label' => 'example'],\n    ],\n    */\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n];\n");

        $this->assertSame(['groups' => [], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));

        $this->assertSame(
            "<?php\n\nreturn [\n    /*\n    'groups' => [\n        'shop' => ['label' => 'example'],\n    ],\n    */\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group', 'hidden' => true],\n    ],\n];\n",
            file_get_contents($this->path),
        );
        $this->assertTrue((require $this->path)['groups']['shop']['hidden']);
    }

    #[Test]
    public function it_hides_the_real_group_and_leaves_a_nested_groups_like_array_untouched(): void
    {
        $this->writeList("<?php\n\nreturn [\n    'section' => [\n        'orders' => [\n            'groups' => [\n                'shop' => ['label' => 'nested'],\n            ],\n        ],\n    ],\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n];\n");

        $this->assertSame(['groups' => [], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));

        $config = require $this->path;
        $this->assertTrue($config['groups']['shop']['hidden']);
        $this->assertSame(['label' => 'nested'], $config['section']['orders']['groups']['shop']);
    }

    #[Test]
    public function it_writes_nothing_when_the_groups_key_is_declared_twice(): void
    {
        $list = "<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'first'],\n    ],\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n];\n";
        $this->writeList($list);

        $this->assertSame(['groups' => ['shop'], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));

        $this->assertSame($list, file_get_contents($this->path));
    }

    #[Test]
    public function it_hides_the_real_group_when_interpolated_text_ends_in_a_bracket(): void
    {
        $this->writeList("<?php\n\nreturn [\n    'section' => [\n        'note' => \"{\$_SERVER['REQUEST_TIME']}]\",\n        'groups' => [\n            'shop' => ['label' => 'nested'],\n        ],\n    ],\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n];\n");

        $this->assertSame(['groups' => [], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));

        $config = require $this->path;
        $this->assertTrue($config['groups']['shop']['hidden']);
        $this->assertSame(['label' => 'nested'], $config['section']['groups']['shop']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function overriddenDeclarations(): array
    {
        return [
            'later double-quoted key' => ["<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'first'],\n        \"shop\" => ['label' => 'admin.label.shop_group'],\n    ],\n];\n"],
            'overriding spread' => ["<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'first'],\n        ...['shop' => ['label' => 'admin.label.shop_group']],\n    ],\n];\n"],
            'ternary after the array' => ["<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'first'],\n    ],\n] ? [\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n] : [];\n"],
        ];
    }

    #[Test]
    #[DataProvider('overriddenDeclarations')]
    public function it_writes_nothing_when_the_edited_declaration_is_not_the_effective_one(string $list): void
    {
        $this->writeList($list);

        $this->assertSame(['groups' => ['shop'], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));

        $this->assertSame($list, file_get_contents($this->path));
    }

    #[Test]
    public function it_names_only_the_overridden_group_when_a_batch_fails_verification(): void
    {
        $list = "<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n        'blog' => ['label' => 'first'],\n        \"blog\" => ['label' => 'admin.label.blog_group'],\n    ],\n];\n";
        $this->writeList($list);

        $this->assertSame(['groups' => ['blog'], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true, 'blog' => true]));

        $this->assertSame($list, file_get_contents($this->path));
    }

    #[Test]
    public function it_writes_nothing_when_lines_end_in_a_bare_carriage_return(): void
    {
        $list = "<?php\r\rreturn [\r    'groups' => [\r        'shop' => ['label' => 'admin.label.shop_group'],\r    ],\r];\r";
        $this->writeList($list);

        $this->assertSame(['groups' => ['shop'], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));

        $this->assertSame($list, file_get_contents($this->path));
    }

    #[Test]
    public function the_shipped_list_round_trips_byte_for_byte_for_every_group_whatever_it_hides(): void
    {
        $shipped = (string) file_get_contents(dirname(__DIR__, 5).'/config/eraCms/admin/list.php');
        $this->writeList($shipped);
        $file = new DashboardGroupsFile($this->path);

        foreach ($file->groups() as $code => $group) {
            $hidden = $group->isHidden();

            $this->assertSame(['groups' => [], 'sections' => []], $file->write([$code => ! $hidden]), $code);
            $this->assertSame(! $hidden, $file->groups()[$code]->isHidden(), $code);
            $this->assertSame(['groups' => [], 'sections' => []], $file->write([$code => $hidden]), $code);
            $this->assertSame($shipped, file_get_contents($this->path), $code);
        }
    }

    #[Test]
    public function the_shipped_list_round_trips_byte_for_byte_for_the_projects_and_products_sections_whatever_they_hide(): void
    {
        $shipped = (string) file_get_contents(dirname(__DIR__, 5).'/config/eraCms/admin/list.php');
        $this->writeList($shipped);
        $file = new DashboardGroupsFile($this->path);

        foreach (['projects', 'products'] as $code) {
            $hidden = $file->sections()[$code]->isHidden();

            $this->assertSame(['groups' => [], 'sections' => []], $file->write([], [$code => ! $hidden]), $code);
            $this->assertSame(! $hidden, $file->sections()[$code]->isHidden(), $code);
            $this->assertSame(['groups' => [], 'sections' => []], $file->write([], [$code => $hidden]), $code);
            $this->assertSame($shipped, file_get_contents($this->path), $code);
        }
    }

    #[Test]
    public function it_hides_a_group_and_a_section_in_one_write(): void
    {
        $this->writeList("<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n    'section' => [\n        'products' => [\n            'model' => 'Product',\n            'section' => 'shop',\n            'menu' => ['home' => true],\n        ],\n    ],\n];\n");
        $file = new DashboardGroupsFile($this->path);

        $this->assertSame(['groups' => [], 'sections' => []], $file->write(['shop' => true], ['products' => true]));
        $this->assertTrue($file->groups()['shop']->isHidden());
        $this->assertTrue($file->sections()['products']->isHidden());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unrecognisableSectionDeclarations(): array
    {
        return [
            'no section entry' => ["        'products' => [\n            'model' => 'Product',\n        ],\n"],
            'hidden in another form' => ["        'products' => [\n            'section' => 'shop',\n            'hidden' => false,\n        ],\n"],
            'declared on one line' => ["        'products' => ['section' => 'shop'],\n"],
            'declared twice' => ["        'products' => [\n            'section' => 'shop',\n        ],\n        'products' => [\n            'section' => 'shop',\n        ],\n"],
        ];
    }

    #[Test]
    #[DataProvider('unrecognisableSectionDeclarations')]
    public function it_names_the_section_and_writes_nothing_when_its_declaration_is_not_recognisable(string $sections): void
    {
        $list = "<?php\n\nreturn [\n    'groups' => [\n        'shop' => ['label' => 'admin.label.shop_group'],\n    ],\n    'section' => [\n{$sections}    ],\n];\n";
        $this->writeList($list);

        $this->assertSame(['groups' => [], 'sections' => ['products']], new DashboardGroupsFile($this->path)->write(['shop' => true], ['products' => true]));
        $this->assertSame($list, file_get_contents($this->path));
    }

    #[Test]
    public function every_candidate_is_owner_only_while_it_is_verified_and_the_written_file_keeps_its_mode(): void
    {
        $this->writeList($this->probedList("        'shop' => ['label' => 'admin.label.shop_group'],\n        'blog' => ['label' => 'first'],\n        \"blog\" => ['label' => 'admin.label.blog_group'],\n"));
        $this->assertTrue(chmod($this->path, 0644));
        $file = new DashboardGroupsFile($this->path);

        $this->assertSame(['groups' => ['blog'], 'sections' => []], $file->write(['shop' => true, 'blog' => true]));
        $this->assertSame(['groups' => [], 'sections' => []], $file->write(['shop' => true]));

        $candidateModes = array_diff_key($GLOBALS['eracms_required_modes'], [realpath($this->path) => true]);
        $this->assertCount(4, $candidateModes);
        $this->assertSame([0600], array_values(array_unique($candidateModes)));
        clearstatcache();
        $this->assertSame(0644, fileperms($this->path) & 0777);
        $this->assertTrue((require $this->path)['groups']['shop']['hidden']);
    }

    #[Test]
    public function it_writes_nothing_and_evaluates_no_candidate_when_the_directory_is_unwritable(): void
    {
        if (function_exists('posix_getuid') && posix_getuid() === 0) {
            $this->markTestSkipped('Directory permissions do not bind root.');
        }

        $directory = sys_get_temp_dir().'/eracms_config_'.uniqid();
        $this->assertTrue(mkdir($directory));
        $this->path = $directory.'/list.php';
        $list = $this->probedList("        'shop' => ['label' => 'admin.label.shop_group'],\n");
        $this->writeList($list);
        $this->assertTrue(chmod($directory, 0555));

        try {
            $this->assertSame(['groups' => ['shop'], 'sections' => []], new DashboardGroupsFile($this->path)->write(['shop' => true]));
        } finally {
            chmod($directory, 0755);
        }

        $this->assertSame($list, file_get_contents($this->path));
        $this->assertSame([], $GLOBALS['eracms_required_modes']);
        unlink($this->path);
        rmdir($directory);
    }

    /**
     * A list.php that records, each time it is required, the mode of the file being evaluated.
     */
    private function probedList(string $groups): string
    {
        $GLOBALS['eracms_required_modes'] = [];

        return "<?php\n\nreturn [\n    'groups' => [\n{$groups}    ],\n    'probe' => is_int(\$GLOBALS['eracms_required_modes'][__FILE__] = fileperms(__FILE__) & 0777),\n];\n";
    }

    private function writeList(string $contents): void
    {
        $this->assertNotFalse(file_put_contents($this->path, $contents));
    }
}
