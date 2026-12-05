<?php

namespace App\eraCms\Domain\Store\Cart\Action;

use App\eraCms\Domain\Store\Cart\CartStatus;
use App\Models\User;

class DisableUserAbandonmentCartAction
{
    public function __construct(private ?User $user) {}

    public function execute()
    {
        if (! $this->user) {
            return false;
        }

        return $this->disable();
    }

    /**
     * Disable the user's selected New Cart IDs through primary-key updates, avoiding
     * a MySQL scan that can lock another customer's Cart while its coupon is locked.
     *
     * @return false|int
     */
    public function disable(): bool|int
    {
        if (! $this->user) {
            return false;
        }
        $cartIds = $this->user->carts()->withStatus(CartStatus::New)->pluck('id');
        if ($cartIds->isNotEmpty()) {
            $disabled = 0;
            foreach ($cartIds as $cartId) {
                $disabled += $this->user->carts()->whereKey($cartId)
                    ->withStatus(CartStatus::New)
                    ->update(['status' => CartStatus::Disabled->value]);
            }

            return $disabled;
        }

        return false;
    }
}
