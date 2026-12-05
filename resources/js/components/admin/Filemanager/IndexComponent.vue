<script setup>
import { computed, ref } from 'vue';
import { useMediaQuery } from '@vueuse/core';
import { useI18n } from 'vue-i18n';
import { useMediaLibrary, mediaDisplayName, mediaMeta } from '../repository/Filemanager.js';
import MediaItem from './MediaItem.vue';
import MediaThumb from './MediaThumb.vue';
import SearchBox from './SearchBoxComponent.vue';
import MediaEdit from './MediaEditComponent.vue';
import Loader from '../../BaseComponent/LoaderComponent.vue';
import { Dialog, DialogContent, DialogTitle, DialogClose } from '../ui/dialog';

const props = defineProps({
    uploadedId: { type: String, default: '' }, initialId: { type: String, default: '' }, selectedId: { type: String, default: null },
    params: { type: Object, default: () => ({}) }, searchText: { type: String, default: '' }, disabled: { type: Boolean, default: false },
    /** Offers metadata edit and delete; without it the grid only picks a media. */
    manage: { type: Boolean, default: true },
});
const emit = defineEmits(['select', 'update:searchText', 'busy']);
const { t } = useI18n();
const { items, loading, deleting, fetchData, deleteItem } = useMediaLibrary(props, emit);
const isMobile = useMediaQuery('(max-width: 767px)');
const detailsOpen = ref(false);
const selectedMedia = computed(() => items.value.find(item => String(item.id) === props.selectedId));
const itemList = computed(() => items.value.filter(item => String(item.id) === props.uploadedId || ['title', 'file_name', 'media_type', 'file_ext', 'category']
    .some(key => String(item[key] ?? '').toLowerCase().includes(props.searchText.toLowerCase()))));

function select(id) {
    if (props.disabled) return;
    emit('select', id);
    detailsOpen.value = props.manage;
}

/** The modal footer shows the selection and reopens its details sheet on mobile. */
defineExpose({ selectedMedia, openDetails: () => { detailsOpen.value = true; } });

function remove(item) {
    const title = document.createElement('b');
    title.textContent = mediaDisplayName(item);
    deleteItem(item, { title: t('admin.file_manager.delete_media'),
        html: t('admin.file_manager.delete_media_message', { msg: title.outerHTML }),
        yes: t('admin.label.btn_yes'), no: t('admin.label.btn_no'), destructive: true });
}
</script>

<template>
  <div class="filemanager-library">
    <div class="flex min-h-0 min-w-0 flex-col gap-3 p-3 md:gap-3.5 md:px-5 md:py-[18px]">
      <search-box
        :model-value="searchText"
        @update:model-value="emit('update:searchText', $event)"
      />
      <p
        v-if="!loading && items.length"
        class="m-0 text-[13px] text-muted-foreground max-md:hidden"
      >
        {{ $t('admin.file_manager.count', { shown: itemList.length, total: items.length }) }}
      </p>
      <div class="filemanager-grid">
        <loader
          v-if="loading"
          class="col-span-full"
          :is-loading="loading"
        />
        <media-item
          v-for="item in itemList"
          v-else
          :key="item.id"
          :media="item"
          :selected="selectedId === String(item.id)"
          :disabled="disabled"
          :deletable="manage"
          @select="select"
          @delete="remove"
        />
        <p
          v-if="!loading && !itemList.length"
          class="media-empty col-span-full"
          role="status"
        >
          {{ $t(items.length ? 'admin.file_manager.no_match' : 'admin.file_manager.empty') }}
        </p>
      </div>
    </div>
    <p
      v-if="!isMobile && !selectedMedia"
      class="filemanager-details m-0 items-center justify-center gap-2.5 p-5 text-center text-muted-foreground"
    >
      <i
        class="far fa-hand-pointer fa-xl"
        aria-hidden="true"
      />{{ $t('admin.file_manager.select_hint') }}
    </p>
    <Dialog
      :open="isMobile && detailsOpen && !!selectedMedia"
      @update:open="!disabled && (detailsOpen = $event)"
    >
      <component
        :is="isMobile ? DialogContent : 'aside'"
        v-if="selectedMedia && (!isMobile || detailsOpen)"
        class="filemanager-details"
        :aria-describedby="undefined"
      >
        <span
          class="mx-auto mt-2 h-[5px] w-10 shrink-0 rounded-full bg-border md:hidden"
          aria-hidden="true"
        />
        <div class="flex shrink-0 items-center gap-3 border-input px-4 pt-2 pb-3 max-md:border-b md:px-5 md:pt-[18px] md:pb-0">
          <media-thumb
            :media="selectedMedia"
            class="size-12 rounded-lg text-xl md:size-[72px] md:rounded-[10px] md:text-2xl"
          />
          <div class="flex min-w-0 flex-1 flex-col">
            <component
              :is="isMobile ? DialogTitle : 'h3'"
              class="m-0 truncate text-sm font-semibold text-foreground"
            >
              {{ mediaDisplayName(selectedMedia) }}
            </component>
            <span class="truncate font-mono text-xs uppercase text-muted-foreground">{{ mediaMeta(selectedMedia) }}</span>
          </div>
          <DialogClose
            v-if="isMobile"
            :aria-disabled="disabled ? 'true' : undefined"
            type="button"
            class="btn-close size-[44px]"
            :aria-label="$t('admin.label.close')"
          />
        </div>
        <div class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-4 md:px-5">
          <media-edit
            v-if="manage"
            :media-id="selectedId"
            :disabled="disabled"
            @busy="emit('busy', $event)"
            @saved="fetchData"
          />
        </div>
        <div
          v-if="isMobile && manage"
          class="flex shrink-0 border-t border-input p-4"
        >
          <button
            type="button"
            class="btn btn-outline-danger filemanager-action w-full"
            :aria-disabled="disabled || deleting ? 'true' : null"
            @click="remove(selectedMedia)"
          >
            <i
              class="fas fa-trash text-xs"
              aria-hidden="true"
            />{{ $t('admin.file_manager.delete_media') }}
          </button>
        </div>
      </component>
    </Dialog>
  </div>
</template>
