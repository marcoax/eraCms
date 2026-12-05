<?php

namespace Tests\Feature\Console;

use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentPool;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The command writing the local Placeholder Content pool: it regenerates the
 * locales asked for and keeps the texts of the others.
 */
class EraPlaceholderContentPoolTest extends TestCase
{
    private string $poolPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->poolPath = sys_get_temp_dir().'/placeholder-content-pool-'.uniqid();
        File::ensureDirectoryExists($this->poolPath);
        file_put_contents($this->poolPath.'/it.php', "<?php\n\nreturn ['titles' => ['Scritto a mano'], 'paragraphs' => ['Testo scritto a mano.']];\n");
        $this->app->instance(PlaceholderContentPool::class, new PlaceholderContentPool($this->poolPath));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->poolPath);

        parent::tearDown();
    }

    #[Test]
    public function it_writes_the_locale_asked_for_and_keeps_the_others(): void
    {
        $this->artisan('eracms:placeholder-content-pool', ['locales' => ['en']])->assertSuccessful();

        $this->assertSame(['titles' => ['Scritto a mano'], 'paragraphs' => ['Testo scritto a mano.']], require $this->poolPath.'/it.php');

        $pool = require $this->poolPath.'/en.php';
        $this->assertNotEmpty($pool['titles']);
        $this->assertCount(30, $pool['paragraphs']);
        foreach ([...$pool['titles'], ...$pool['paragraphs']] as $text) {
            $this->assertMatchesRegularExpression('/^[^_"]+$/u', $text);
        }
    }

    #[Test]
    public function it_refuses_an_invalid_locale(): void
    {
        $this->artisan('eracms:placeholder-content-pool', ['locales' => ['../en']])->assertFailed();
        $this->assertSame(['it.php'], array_map('basename', File::glob($this->poolPath.'/*.php')));
    }
}
