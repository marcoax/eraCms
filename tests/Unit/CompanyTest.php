<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UserHelper;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function a_company_can_has_many_users()
    {
        $company = $this->createUserAndCompanySimple(['code' => 'magutti']);

        $this->createUser(['company_code' => 'acme']);

        $this->assertCount(2, $company->users);
    }

    #[Test]
    public function an_user_can_has_a_company()
    {
        $company = $this->createCompany(['code' => 'magutti']);
        $user = $this->createUser(['company_code' => $company->code]);

        $this->assertEquals($company->code, $user->company->code);
    }
}
