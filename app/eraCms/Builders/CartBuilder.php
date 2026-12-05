<?php

namespace App\eraCms\Builders;

use App\eraCms\Domain\Store\Cart\CartStatus;
use App\Models\Cart;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends Builder<Cart>
 */
class CartBuilder extends Builder
{
    public function findByToken(string $token): ?Cart
    {

        return $this->withStatus(CartStatus::New)->where('token', '=', $token)->first();
    }

    public function withStatus(CartStatus $status): static
    {
        return $this->where('status', $status->value);
    }
}
