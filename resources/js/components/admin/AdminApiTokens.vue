<template>
  <div
    v-if="available && owner"
    class="flex flex-col gap-3"
    role="group"
    :aria-label="t('admin.label.api_tokens')"
  >
    <div
      v-if="canCreate"
      class="flex flex-wrap gap-2"
    >
      <input
        :id="id"
        v-model.trim="tokenName"
        type="text"
        class="form-control flex-1"
        :aria-label="t('admin.api_tokens.name')"
        :placeholder="t('admin.api_tokens.name')"
        @keydown.enter.prevent="generate"
      >
      <button
        type="button"
        class="btn btn-primary"
        :disabled="processing"
        @click="generate"
      >
        {{ t('admin.api_tokens.generate') }}
      </button>
    </div>

    <div
      v-if="plainTextToken"
      class="alert alert-warning flex flex-col gap-2"
      role="status"
    >
      <span>{{ t('admin.api_tokens.shown_once') }}</span>
      <div class="input-group">
        <input
          :value="plainTextToken"
          type="text"
          class="form-control font-mono"
          readonly
          :aria-label="t('admin.api_tokens.new_token')"
        >
        <button
          type="button"
          class="btn btn-outline input-group-text"
          @click="copy"
        >
          {{ t('admin.api_tokens.copy') }}
        </button>
      </div>
    </div>

    <p
      v-if="loaded && !tokens.length"
      class="m-0 text-muted-foreground"
    >
      {{ t('admin.api_tokens.empty') }}
    </p>
    <table
      v-else-if="tokens.length"
      class="table"
    >
      <thead>
        <tr>
          <th>{{ t('admin.api_tokens.name') }}</th>
          <th>{{ t('admin.api_tokens.created_at') }}</th>
          <th>{{ t('admin.api_tokens.last_used_at') }}</th>
          <th><span class="sr-only">{{ t('admin.api_tokens.revoke') }}</span></th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="token in tokens"
          :key="token.id"
        >
          <td>{{ token.name }}</td>
          <td>{{ formatDate(token.created_at) }}</td>
          <td>{{ token.last_used_at ? formatDate(token.last_used_at) : t('admin.api_tokens.never_used') }}</td>
          <td class="text-end">
            <button
              type="button"
              class="btn btn-outline btn-sm"
              @click="revoke(token)"
            >
              {{ t('admin.api_tokens.revoke') }}
            </button>
          </td>
        </tr>
      </tbody>
    </table>
    <div v-if="tokens.length">
      <button
        type="button"
        class="btn btn-danger"
        @click="revokeAll"
      >
        {{ t('admin.api_tokens.revoke_all') }}
      </button>
    </div>
    <div v-if="data.docsUrl">
      <a
        :href="data.docsUrl"
        class="btn btn-outline"
        target="_blank"
        rel="noopener"
      >{{ t('admin.api_tokens.docs') }}</a>
    </div>
  </div>
</template>
<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { useAdminApiTokens, type ApiTokensField } from '../composable/useAdminApiTokens';

defineOptions({ inheritAttrs: false });

/**
 * `data` is the field's componentData; the field submits nothing with the form, every action has its own endpoint.
 * `ownerId` names the operator whose tokens are shown when `data` was built without a record (the modals).
 * A refused list hides the whole field.
 */
const props = defineProps<{ data: ApiTokensField; ownerId?: number | string; id?: string }>();

const { t, locale } = useI18n();
const {
    tokens, loaded, available, canCreate, processing, tokenName, plainTextToken, owner,
    generate, copy, revoke, revokeAll,
} = useAdminApiTokens(() => props.data, () => props.ownerId);

const formatDate = (value: string): string => new Date(value).toLocaleString(locale.value);
</script>
