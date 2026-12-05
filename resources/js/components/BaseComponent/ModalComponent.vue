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
const isFullscreen = ref(false);

const props = defineProps({
	show: { required: true ,type:Boolean},
	preventBackgroundScrolling: { default: true, type:Boolean },
	canEnlarge:{ default: true,type:Boolean },
	/** Accessible name of the close button; the website has no admin translations. */
	closeLabel: { type: String, default: '' },
	hideFooter: {
		type:Boolean,
		default: false
	},
  fullscreen:{
    type: Boolean,
    required: false,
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

onClickOutside(target, (event) => {

	if(event.target.className==='vue-modal-backdrop')  dismiss();
},{
	ignore:['div.flatpickr-calendar']
});

const escapeHandler = e => {
	if (e.key === 'Escape' && props.show) {
		console.log('close');
		dismiss();
	}
};

onMounted(() => {
	document.addEventListener('keydown', escapeHandler);
  isFullscreen.value = props?.fullscreen??false;
});
onUnmounted(() => {
	document.removeEventListener('keydown', escapeHandler);
	if (props.show && props.preventBackgroundScrolling) {
		document.body.style.removeProperty('overflow');
	}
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
        :class="[isFullscreen ? 'w-full max-w-full':$attrs?.size]"
      >
        <div
          class="vue-modal-handle"
          aria-hidden="true"
        />
        <div class="vue-modal-header">
          <h5 class="vue-modal-header-caption">
            <slot name="modal-header">
              Modal Header
            </slot>
          </h5>
        </div>
        <div class="vue-modal-body text-sm gap-3">
          <slot name="modal-body" />
        </div>
        <div
          v-if="!hideFooter"
          class="grid gap-2 vue-modal-footer"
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

        <button
          type="button"
          class="vue-modal-close"
          :aria-label="closeLabel || $t('admin.label.close')"
          @click="dismiss"
        >
          <i
            class="fas fa-times"
            aria-hidden="true"
          />
        </button>
        <button
          v-if="canEnlarge"
          type="button"
          class="vue-modal-enlarge"
          :aria-label="isFullscreen ? $t('admin.label.collapse_modal') : $t('admin.label.expand_modal')"
          @click="isFullscreen=!isFullscreen"
        >
          <i
            class="fa-solid"
            :class="isFullscreen ? 'fa-minimize' : 'fa-maximize'"
            aria-hidden="true"
          />
        </button>
      </div>
    </div>
  </transition>
</template>
