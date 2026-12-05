<script setup lang="ts">
import { computed } from 'vue';
import useOrderStore from '../../composable/useOrderStore';
import formatCurrencyApi from '../../composable/useCurrencyFormatterApi';

const { reorderAction, sendOrderNotification } = useOrderStore();
const { formatCurrency } = formatCurrencyApi();

const props = defineProps({
  order: {
    type: Object,
    required: true,
  },
});

const isPaid = computed(() => Number(props.order.payment?.is_paid) === 1);
</script>

<template>
  <tr role="row">
    <th
      role="rowheader"
      scope="row"
      class="reserved-order-reference"
    >
      {{ order.reference }}
    </th>
    <td
      role="cell"
      class="reserved-order-date"
    >
      <time :datetime="order.created_at">{{ order.created_at.split('-').reverse().join('.') }}</time>
    </td>
    <td
      role="cell"
      class="reserved-order-products"
    >
      {{ $t('store.dashboard.product_count', order.products_display.length) }}
    </td>
    <td
      role="cell"
      class="reserved-order-payment"
    >
      <span
        class="reserved-order-payment-status"
        :class="isPaid
          ? 'bg-feedback-success text-feedback-success-foreground'
          : order.payment ? 'bg-feedback-pending text-feedback-pending-foreground' : 'bg-page text-ink-750'"
        :title="order.payment_label?.payment"
      >
        {{ isPaid
          ? $t('store.payment.paid')
          : order.payment ? $t('store.payment.unpaid') : '—' }}
      </span>
    </td>
    <td
      role="cell"
      class="reserved-order-discount"
    >
      {{ order.coupon_display || '—' }}
    </td>
    <td
      role="cell"
      class="reserved-order-total"
    >
      {{ formatCurrency(order.total_cost) }}
    </td>
    <td
      role="cell"
      class="reserved-order-actions"
    >
      <div class="flex flex-wrap items-center gap-2 lg:justify-end">
        <a
          class="reserved-order-action reserved-order-view"
          :href="order.detail_url"
        >
          {{ $t('store.dashboard.table.view') }}
        </a>
        <button
          type="button"
          class="reserved-order-action"
          @click="reorderAction(order.token)"
        >
          {{ $t('store.dashboard.table.reorder') }}
        </button>
        <button
          type="button"
          class="reserved-order-action reserved-order-resend"
          :aria-label="$t('store.dashboard.table.resend_email')"
          @click="sendOrderNotification(order.token)"
        >
          <i
            class="fa-regular fa-envelope"
            aria-hidden="true"
          />
        </button>
      </div>
    </td>
  </tr>
</template>
