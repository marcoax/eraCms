<?php

namespace App\eraCms\Domain\Store\Api;

use App\eraCms\Domain\Store\Requests\AddWishlistItemRequest;
use App\eraCms\Domain\Store\Requests\DeleteWishlistItemRequest;
use App\eraCms\Domain\Store\Wishlist\Action\AddItemToWishlist;
use App\eraCms\Domain\Store\Wishlist\Action\DeleteItemFromWishlistAction;
use App\eraCms\Domain\Store\Wishlist\Service\UserWishlistService;
use Illuminate\Http\JsonResponse;

class WishlistController extends StoreAPIController
{
    public function index() {}

    public function addItem(AddWishlistItemRequest $request): JsonResponse
    {
        new AddItemToWishlist(auth_user())->execute($request->only(['product_code', 'quantity', 'note', 'product_variant_id']));

        return $this->responseWithSuccess(__('store.wishlist.item_add_success'));
    }

    public function deleteItem(DeleteWishlistItemRequest $request): JsonResponse
    {
        $wishlist = UserWishlistService::getUserWishlist(auth_user());
        if (new DeleteItemFromWishlistAction($wishlist)->execute($request->get('id'))) {
            return $this->responseWithSuccess(__('store.wishlist.item_delete_success'));
        }

        return $this->responseWithInvalidData()->apiResponse();
    }
}
