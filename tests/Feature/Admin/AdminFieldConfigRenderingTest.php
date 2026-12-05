<?php

namespace Tests\Feature\Admin;

use App\Models\AdminUser;
use App\Models\Example;
use App\Models\Role;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The advanced admin fields receive their client configuration from the value object as a
 * `data-config` JSON attribute: the browser no longer redeclares formats or cropper options.
 */
class AdminFieldConfigRenderingTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    private DOMXPath $page;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminOption = $this->getAdminOptionSetUp();
        $adminUser = AdminUser::factory()->create();
        $adminUser->roles()->attach(Role::factory()->create(['name' => 'admin', 'level' => 10]));
        $this->actingAs($adminUser, 'admin');

        $example = Example::factory()->create();
        $response = $this->get(route('admin_edit', ['section' => 'examples', 'id' => $example->id]));
        $response->assertOk();

        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $this->page = new DOMXPath($document);
    }

    #[Test]
    public function a_date_picker_declares_the_format_it_validates(): void
    {
        $this->assertSame(['dateFormat' => 'd-m-Y'], $this->configOf('//input[@name="date"][@data-admin-date]'));
    }

    #[Test]
    public function a_time_picker_declares_hours_and_minutes_without_a_calendar(): void
    {
        $this->assertSame(
            ['dateFormat' => 'H:i', 'enableTime' => true, 'noCalendar' => true],
            $this->configOf('//input[@name="time"][@data-admin-date]'),
        );
    }

    #[Test]
    public function both_ends_of_a_date_range_declare_the_calendar_date_format(): void
    {
        $this->assertSame(['dateFormat' => 'd-m-Y'], $this->configOf('//input[@name="date_start"][@data-admin-date]'));
        $this->assertSame(['dateFormat' => 'd-m-Y'], $this->configOf('//input[@name="date_end"][@data-admin-date]'));
    }

    #[Test]
    public function a_cropper_field_declares_its_cropper_and_canvas_options(): void
    {
        $this->assertEquals([
            'cropper' => ['aspectRatio' => 1, 'viewMode' => 0, 'dragMode' => 'move'],
            'canvas' => [
                'fillColor' => '#ffffff',
                'extension' => 'jpg',
                'width' => 400,
                'height' => 400,
                'imageSmoothingEnabled' => true,
                'imageSmoothingQuality' => 'high',
            ],
        ], $this->configOf('//input[@data-admin-cropper="image_crop"]'));
    }

    #[Test]
    public function the_media_cropper_declares_the_section_options(): void
    {
        $this->assertEquals([
            'cropper' => ['aspectRatio' => 1, 'viewMode' => 0, 'dragMode' => 'move'],
            'canvas' => [
                'fillColor' => 'transparent',
                'format' => 'jpeg',
                'extension' => 'jpg',
                'width' => 400,
                'height' => 400,
                'imageSmoothingEnabled' => true,
                'imageSmoothingQuality' => 'high',
            ],
        ], $this->configOf('//input[@data-admin-cropper="media"]'));
    }

    #[Test]
    public function a_map_declares_the_names_of_its_coordinate_fields(): void
    {
        $this->assertSame(['latField' => 'lat', 'lngField' => 'lng'], $this->configOf('//*[@data-admin-map]'));
    }

    /**
     * @return array<string, mixed>
     */
    private function configOf(string $element): array
    {
        $nodes = $this->page->query($element);
        $this->assertSame(1, $nodes->length, "Expected exactly one element matching $element.");

        return json_decode($nodes->item(0)->getAttribute('data-config'), true, flags: JSON_THROW_ON_ERROR);
    }
}
