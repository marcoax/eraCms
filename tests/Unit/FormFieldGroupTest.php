<?php

namespace Tests\Unit;

use App\eraCms\Admin\Dictionary\FormFieldGroup;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The seo/ordinary split of an admin form used to be a `seo` prefix check
 * written twice, once negated. These lock the single rule that replaced it.
 */
class FormFieldGroupTest extends TestCase
{
    #[Test]
    public function a_key_prefixed_with_seo_belongs_to_the_seo_group(): void
    {
        $this->assertSame(FormFieldGroup::SEO, FormFieldGroup::of('seo_title'));
        $this->assertSame(FormFieldGroup::MAIN, FormFieldGroup::of('title'));
    }

    #[Test]
    public function the_group_shown_matches_the_group_of_its_own_fields(): void
    {
        $this->assertSame(FormFieldGroup::of('seo_title'), FormFieldGroup::shown(true));
        $this->assertSame(FormFieldGroup::of('title'), FormFieldGroup::shown(false));
    }
}
