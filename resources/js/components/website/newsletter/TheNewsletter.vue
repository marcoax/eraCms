<script setup lang="ts">
import {useI18n} from 'vue-i18n';
import {ref} from 'vue';
import {HTTP} from '../../../features/http-common';
import {notifyAlert} from '../../composable/useNotifier';
const {t} = useI18n(); // use as global scope
const email = ref('');
const privacy = ref(false);

defineProps({
	privacyUrl: {
		type: String,
		required: true,
	}
});

const send = async () => {
	const closeText =t('website.close');
	if (privacy.value !== true ) {
		const message = t('website.message.privacy_warning');
		notifyAlert(message,'error',closeText);
		return false;
	}

	const data = {'email': email.value,'privacy':privacy.value};

	try {
		const result = await HTTP.post(`${window.urlAjaxHandler}/api/newsletter`,data);

		const message = result.data.message;
		notifyAlert(message,'success',closeText);
	} catch (ex) {
		const httpError = ex as { message: string; response?: { data?: { message?: string } } };
		const error = httpError.response?.data?.message || httpError.message;
		notifyAlert(error,'error',closeText);
	}
};
</script>

<template>
  <div class="grid gap-2 mb-0">
    <div class="newsletter-form flex items-center">
      <input
        v-model="email"
        type="email"
        class="form-control-square bg-white "
        name="email"
        :placeholder="$t('website.newsletters_placeholder')"
        required
      >
      <button
        id="btn-newsletter-subscribe"
        type="submit"
        class="btn btn-primary"
        @click.prevent="send"
      >
        {{ $t('website.send') }}
      </button>
    </div>
    <div class="pt-2">
      <div class="form-check">
        <input
          id="privacy"
          v-model="privacy"
          type="checkbox"
          class="form-check-input"
          required
          name="privacy"
        ><label
          class="ml-2 custom-control-label"
          for="newsletter-privacy"
        ><a
          :href="privacyUrl"
        > {{ t('website.message.privacy') }} </a></label>
      </div>
    </div>
  </div>
</template>