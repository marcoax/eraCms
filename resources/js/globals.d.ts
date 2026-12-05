import type { Emitter } from 'mitt';

interface CartUpdate {
    cart_count: number;
    cart_items: Record<string, unknown>[];
}

type CartEvents = {
    ADD_ITEM_TO_CART: CartUpdate;
    DELETE_ITEM_FROM_CART: CartUpdate;
    SET_VARIANT_ATTRIBUTE: { item: Record<string, unknown>; index: number };
};

/**
 * Globals assigned on window by the website entry points and layout.
 */
declare global {
    interface Window {
        cartBus: Emitter<CartEvents>;
        urlAjaxHandler: string;
        StoreConfig: { currency: string; wishlist: string; [key: string]: unknown };
    }
    const cartBus: Window['cartBus'];
    const _: typeof import('lodash');
}

export {};
