<script setup lang="ts">
import useWishlist from '../../composable/useWishlist';
const { addProductToWishlist } = useWishlist();
</script>
<template>
  <button
    type="button"
    @click.prevent.stop="addProductToWishlist()"
  >
    <svg
      width="18"
      height="18"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="1.8"
      aria-hidden="true"
    >
      <path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" />
    </svg>
    {{ $t('store.wishlist.add_to_wishlist') }}
  </button>
</template>
