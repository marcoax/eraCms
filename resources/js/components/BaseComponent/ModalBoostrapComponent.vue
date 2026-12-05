<script>
// use normal <script> to declare options
export default {
	inheritAttrs: false
};
</script>
<script setup>
import {watch, onMounted, ref, onUnmounted} from 'vue';
import { onClickOutside } from '@vueuse/core';
const emit = defineEmits(['close']);

const target = ref(null);

const props = defineProps({
	show: { type: Boolean, required: true },
	preventBackgroundScrolling: { type: Boolean, default: true },
	hideFooter: {
		type:Boolean,
		default: false
	}
});

watch(
	() => props.show,
	(status) => {
		if (status) {
			if (props.preventBackgroundScrolling) {
				document.body.style.setProperty('overflow', 'hidden');
			}
		} else {
			if (props.preventBackgroundScrolling) {
				document.body.style.removeProperty('overflow');
			}
		}
	},{immediate:true}
);
const dismiss = () => emit('close');

onClickOutside(target, (event) => dismiss());

const escapeHandler = e => {
	if (e.key === 'Escape' && props.show) {
		console.log('close');
		dismiss();
	}
};

onMounted(() => {
	document.addEventListener('keydown', escapeHandler);
});
onUnmounted(() => {
	console.log('remove');
	document.removeEventListener('keydown', escapeHandler);
});
</script>
<template>
  <transition>
    <div
      v-show="show"

      class="vue-modal-backdrop"
    >
      <div
        ref="target"
        class="vue-modal"
        :class="$attrs?.size"
      >
        <div class="vue-modal-header">
          <h5 class="vue-modal-header-caption">
            <slot name="modal-header">
              Modal Header
            </slot>
          </h5>
        </div>
        <div class="vue-modal-body">
          <slot name="modal-body" />
        </div>
        <div
          v-if="!hideFooter"
          class="grid vue-modal-footer"
        >
          <slot
            name="modal-footer"
            :close-modal="dismiss"
          >
            <button
              type="button"
              class="btn btn-primary"
              @click="dismiss"
            >
              Close
            </button>
          </slot>
        </div>
        <i
          class="fas fa-times fa-1x vue-modal-close"
          @click="dismiss"
        />
      </div>
    </div>
  </transition>
</template>

