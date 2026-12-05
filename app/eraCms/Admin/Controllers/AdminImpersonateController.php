<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Domain\Admin\Service\Impersonator;
use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AdminImpersonateController extends Controller
{
    public function __construct(protected Impersonator $impersonator) {}

    public function impersonateAdmin(int $id): RedirectResponse
    {
        $target = AdminUser::findOrFail($id);

        $this->impersonator->startAdmin($this->authorizeStart($target), $target);

        return redirect(url(admin_resolve_path()));
    }

    public function impersonateUser(int $id): RedirectResponse
    {
        $target = User::findOrFail($id);

        $this->impersonator->startUser($this->authorizeStart($target), $target);

        return redirect(url_locale(route('user.dashboard')));
    }

    public function stop(): RedirectResponse
    {
        abort_unless($this->impersonator->isImpersonating(), 403);

        $this->impersonator->stop();

        return redirect(url(admin_resolve_path()));
    }

    private function authorizeStart(AdminUser|User $target): AdminUser
    {
        $operator = Auth::guard('admin')->user();

        abort_unless($operator instanceof AdminUser && $this->impersonator->canStart($target), 403);

        return $operator;
    }
}
