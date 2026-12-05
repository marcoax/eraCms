<template>
  <tr role="row">
    <th
      role="columnheader"
      scope="col"
    >
      {{ $t('store.order.number') }}
    </th>
    <th
      role="columnheader"
      scope="col"
    >
      {{ $t('store.dashboard.table.date') }}
    </th>
    <th
      role="columnheader"
      scope="col"
    >
      {{ $t('store.dashboard.table.products') }}
    </th>
    <th
      role="columnheader"
      scope="col"
    >
      {{ $t('store.dashboard.table.payment') }}
    </th>
    <th
      role="columnheader"
      scope="col"
      class="reserved-order-discount"
    >
      {{ $t('store.order.discount.title') }}
    </th>
    <th
      role="columnheader"
      scope="col"
      class="text-right"
    >
      {{ $t('store.dashboard.table.total') }}
    </th>
    <th
      role="columnheader"
      scope="col"
      class="text-right"
    >
      {{ $t('store.dashboard.table.action') }}
    </th>
  </tr>
</template>
