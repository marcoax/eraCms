<?php

namespace Tests\Unit\Admin;

use App\eraCms\Admin\Helpers\AdminFormResolverComponentTrait;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The static select (`type => select` with an inline `select_data`) used to be
 * rendered by `AdminFormSelect`, a singleton every field mutated in turn: the
 * second select of a request overwrote the options of the first, a field that
 * set no selection inherited the previous one, and name, values and labels were
 * concatenated into the markup unescaped.
 */
class AdminFormStaticSelectTest extends TestCase
{
    #[Test]
    public function two_selects_rendered_in_the_same_request_stay_independent(): void
    {
        $renderer = $this->renderer();

        $first = $renderer->renderStaticSelect('is_active', ['0' => 'btn_no', '1' => 'btn_yes'], '1');
        $second = $renderer->renderStaticSelect('priority', ['1' => 'Low', '2' => 'High'], '');

        $this->assertStringContainsString('name="is_active"', $first);
        $this->assertStringContainsString('<option value="1" selected>btn_yes</option>', $first);

        $this->assertSame(
            '<select name="priority" class="form-select">'
            .'<option value="1">Low</option>'
            .'<option value="2">High</option>'
            .'</select>',
            preg_replace('/\s+(?=[<>])/', '', trim($second))
        );
    }

    #[Test]
    public function the_field_name_the_option_values_and_the_labels_are_escaped(): void
    {
        $markup = $this->renderer()->renderStaticSelect(
            'na"me',
            ['a"b' => '<script>alert(1)</script>'],
            ''
        );

        $this->assertStringNotContainsString('<script>', $markup);
        $this->assertStringContainsString('name="na&quot;me"', $markup);
        $this->assertStringContainsString('value="a&quot;b"', $markup);
        $this->assertStringContainsString('&lt;script&gt;', $markup);
    }

    #[Test]
    public function ordinary_data_renders_the_markup_the_admin_already_expects(): void
    {
        $markup = $this->renderer()->renderStaticSelect('is_active', [0 => 'btn_no', 1 => 'btn_yes'], '1');

        $this->assertSame(
            '<select name="is_active" class="form-select">'
            .'<option value="0">btn_no</option>'
            .'<option value="1" selected>btn_yes</option>'
            .'</select>',
            preg_replace('/\s+(?=[<>])/', '', trim($markup))
        );
    }

    /**
     * A bare holder for the resolver trait: `renderComponent()` receives the
     * field properties explicitly, so the select branch can be exercised without
     * booting the whole admin form.
     */
    private function renderer(): object
    {
        return new class
        {
            use AdminFormResolverComponentTrait;

            public function renderStaticSelect(string $key, array $options, string $value): string
            {
                return (string) $this->renderComponent(['type' => 'select', 'select_data' => $options], null, $key, $value);
            }
        };
    }
}
