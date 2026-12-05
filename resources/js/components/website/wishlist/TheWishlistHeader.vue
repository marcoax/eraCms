<template>
  <tr
    role="row"
    class="text-left font-mono text-xs text-ink-700 uppercase"
  >
    <th
      scope="col"
      class="px-3 py-3"
    >
      {{ $t('store.cart.table.name') }}
    </th>
    <th
      scope="col"
      class="px-3 py-3"
    >
      {{ $t('store.cart.table.price') }}
    </th>
    <th
      scope="col"
      class="px-3 py-3"
    >
      {{ $t('store.cart.table.quantity') }}
    </th>
    <th
      scope="col"
      class="px-3 py-3"
    >
      {{ $t('store.wishlist.add') }}
    </th>
    <th
      scope="col"
      class="px-3 py-3"
    >
      {{ $t('store.wishlist.items.delete') }}
    </th>
  </tr>
</template>
