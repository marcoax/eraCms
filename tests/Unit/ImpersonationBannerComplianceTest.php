<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The banner is the only way out of an impersonated session, so both root
 * layouts must render it. The backend half is exercised over HTTP in
 * `AdminImpersonationTest`; the public site cannot be reached over HTTP in this
 * suite — the localization redirect filter bounces every front-end GET, because
 * routes are registered without the locale prefix in a test process — so the
 * inclusion is pinned here instead.
 */
class ImpersonationBannerComplianceTest extends TestCase
{
    #[Test]
    public function every_root_layout_renders_the_impersonation_banner(): void
    {
        $layouts = [
            'resources/views/admin/master.blade.php',
            'resources/views/website/app.blade.php',
        ];

        foreach ($layouts as $layout) {
            $this->assertMatchesRegularExpression(
                '/<x-impersonation-banner\s*\/>/',
                file_get_contents(__DIR__.'/../../'.$layout),
                $layout.' does not render the impersonation banner.',
            );
        }
    }
}
