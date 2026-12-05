<?php

namespace Tests\Unit\Admin;

use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A section that offers the view action must render: the controller falls back to
 * `admin.view`, a template that does not exist, so a section enabling the action
 * without a `viewTemplate` produces a 500 on a button the list shows.
 */
class AdminViewTemplateTest extends TestCase
{
    #[Test]
    public function every_section_offering_the_view_action_has_a_template_that_exists(): void
    {
        $violations = [];

        foreach (config('eraCms.admin.list.section') as $section => $config) {
            if (! data_get($config, 'actions.view')) {
                continue;
            }

            $template = data_get($config, 'viewTemplate');

            if ($template === null) {
                $violations[] = "[$section] enables actions.view but configures no viewTemplate";

                continue;
            }

            if (! View::exists($template)) {
                $violations[] = "[$section] configures viewTemplate [$template], which does not exist";
            }
        }

        $this->assertSame([], $violations, implode(PHP_EOL, $violations));
    }
}
