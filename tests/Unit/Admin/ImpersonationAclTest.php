<?php

namespace Tests\Unit\Admin;

use App\eraCms\Domain\Admin\Service\ImpersonationAcl;
use App\Models\AdminUser;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ImpersonationAclTest extends TestCase
{
    /**
     * @return array<string, array{class-string, int, int, bool, bool, bool}>
     */
    public static function impersonationCases(): array
    {
        return [
            'self impersonation is refused' => [AdminUser::class, 1, 1, false, false, false],
            'another super user is refused' => [AdminUser::class, 1, 2, true, false, false],
            'nested impersonation is refused' => [AdminUser::class, 1, 2, false, true, false],
            'ordinary administrator is allowed' => [AdminUser::class, 1, 2, false, false, true],
            'front-end user is allowed' => [User::class, 1, 2, false, false, true],
            'front-end user sharing the operator id is allowed' => [User::class, 1, 1, false, false, true],
        ];
    }

    #[Test]
    #[DataProvider('impersonationCases')]
    public function rules_return_the_expected_decision(
        string $targetClass,
        int $actorId,
        int $targetId,
        bool $targetIsSuperUser,
        bool $impersonationInProgress,
        bool $expected,
    ): void {
        $actor = new AdminUser;
        $actor->setAttribute('id', $actorId);
        $target = new $targetClass;
        $target->setAttribute('id', $targetId);

        $this->assertSame(
            $expected,
            (new ImpersonationAcl)->allows(
                $actor,
                $target,
                $targetIsSuperUser,
                $impersonationInProgress,
            ),
        );
    }
}
