<?php

namespace App\eraCms\Domain\Admin\Service;

use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use LogicException;

/**
 * The impersonation session: the guard swap, the state that survives it and the
 * log lines that bound it.
 *
 * The two cases are not symmetric and the difference is hidden here.
 * Impersonating an administrator replaces the identity on the `admin` guard, so
 * the operator's own id is stored before the swap and restored on stop.
 * Impersonating a front-end user logs in on the `web` guard while the `admin`
 * guard stays intact, so stopping is a logout with nothing to restore.
 */
class Impersonator
{
    private const string GUARD_KEY = 'impersonation.guard';

    private const string ORIGINAL_ADMIN_KEY = 'impersonation.original_admin_id';

    private const string NAME_KEY = 'impersonation.name';

    private const string IMPERSONATED_KEY = 'impersonation.impersonated_id';

    public function __construct(private ImpersonationAcl $acl) {}

    /**
     * Whether the signed-in operator may borrow $target's identity right now.
     *
     * The one answer the start route enforces and the list offers: both read the
     * operator, the target's super user role and the running session here.
     */
    public function canStart(AdminUser|User $target): bool
    {
        $operator = Auth::guard('admin')->user();

        return $operator instanceof AdminUser && $this->acl->allows(
            $operator,
            $target,
            $target instanceof AdminUser && $target->hasRole('su'),
            $this->isImpersonating(),
        );
    }

    public function startAdmin(AdminUser $operator, AdminUser $target): void
    {
        Session::put(self::GUARD_KEY, 'admin');
        Session::put(self::ORIGINAL_ADMIN_KEY, $operator->getKey());
        Session::put(self::NAME_KEY, $target->full_name);
        Session::put(self::IMPERSONATED_KEY, $target->getKey());

        Auth::guard('admin')->loginUsingId($target->getKey());

        $this->logStart($operator, $target->getKey(), 'admin');
    }

    public function startUser(AdminUser $operator, User $target): void
    {
        Session::put(self::GUARD_KEY, 'web');
        Session::put(self::ORIGINAL_ADMIN_KEY, $operator->getKey());
        Session::put(self::NAME_KEY, $target->name);
        Session::put(self::IMPERSONATED_KEY, $target->getKey());

        Auth::guard('web')->loginUsingId($target->getKey());

        $this->logStart($operator, $target->getKey(), 'web');
    }

    /**
     * Return the operator to their own identity.
     */
    public function stop(): void
    {
        $guard = Session::get(self::GUARD_KEY);
        $originalAdminId = Session::get(self::ORIGINAL_ADMIN_KEY);
        $impersonatedId = Session::get(self::IMPERSONATED_KEY);

        if ($guard === 'admin') {
            Auth::guard('admin')->loginUsingId($originalAdminId);
        }

        if ($guard === 'web') {
            $webGuard = Auth::guard('web');

            if (! $webGuard instanceof SessionGuard) {
                throw new LogicException('The web guard must use the session driver for impersonation.');
            }

            $webGuard->logoutCurrentDevice();
        }

        Session::forget([self::GUARD_KEY, self::ORIGINAL_ADMIN_KEY, self::NAME_KEY, self::IMPERSONATED_KEY]);

        Log::info('Impersonation stopped', [
            'impersonator_id' => $originalAdminId,
            'impersonated_id' => $impersonatedId,
            'guard' => $guard,
        ]);
    }

    public function isImpersonating(): bool
    {
        return Session::has(self::GUARD_KEY);
    }

    /**
     * The display name of the impersonated account, normalized across the two
     * entity types.
     */
    public function impersonatedName(): ?string
    {
        return Session::get(self::NAME_KEY);
    }

    private function logStart(AdminUser $operator, int|string $targetId, string $guard): void
    {
        Log::info('Impersonation started', [
            'impersonator_id' => $operator->getKey(),
            'impersonated_id' => $targetId,
            'guard' => $guard,
        ]);
    }
}
