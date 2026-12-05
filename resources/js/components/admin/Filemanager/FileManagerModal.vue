<script setup lang="ts">
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import AdminFileUpload from '../AdminFileUpload.vue';
import FileManagerGrid from './IndexComponent.vue';
import FileManagerSelection from './FileManagerSelection.vue';
import { useI18n } from 'vue-i18n';
import { showFieldPreview } from '../../../admin/filemanager-preview';
import type { UploadTexts } from '../../../admin/upload-targets';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '../ui/tabs';
import { Dialog, DialogContent, DialogTitle } from '../ui/dialog';

/** Without canManage the operator only picks from the library: no upload, metadata edit or delete. */
const props = withDefaults(defineProps<{ uploadTexts: UploadTexts; canManage?: boolean }>(), { canManage: true });
type Tab = 'upload' | 'library';

/** The field is committed on Insert alone; search and uploaded selection survive library refreshes. */
const state = reactive({
    field: null as HTMLInputElement | null, selectedId: null as string | null,
    pinnedId: '', uploadedId: '', tab: 'upload' as Tab, params: {} as Record<string, string>,
    searchText: '', busy: false, libraryOpened: false,
});
const isOpen = computed(() => state.field !== null);
const grid = ref<InstanceType<typeof FileManagerGrid> | null>(null);
const { t } = useI18n();
watch(() => state.tab, tab => { if (tab === 'library') state.libraryOpened = true; });

function open(field: HTMLInputElement, params: Record<string, string>): void {
    if (state.busy) return;
    state.field = field;
    state.params = params;
    state.selectedId = field.value && field.value !== '0' ? field.value : null;
    state.pinnedId = state.selectedId ?? '';
    state.tab = state.selectedId || !props.canManage ? 'library' : 'upload';
    state.libraryOpened = state.tab === 'library';
}
function close(): void {
    if (state.busy) return;
    state.field = null;
    state.selectedId = null;
    state.pinnedId = '';
    state.uploadedId = '';
    state.tab = 'upload';
    state.params = {};
    state.searchText = '';
    state.libraryOpened = false;
}
function confirm(): void {
    if (state.busy) return;
    if (state.field) {
        state.field.value = state.selectedId ?? '';
        state.field.dispatchEvent(new Event('change', { bubbles: true }));
        const preview = (state.field.closest('form') ?? document)
            .querySelector<HTMLElement>(`[data-filemanager-preview="${state.field.name}"]`);
        const media = state.selectedId ? grid.value?.selectedMedia : null;
        if (preview && media !== undefined) showFieldPreview(preview, media, t('admin.label.view'), t('admin.label.close'));
    }
    close();
}
function uploaded(id: string): void {
    state.selectedId = id;
    state.pinnedId = id;
    state.uploadedId = id;
}

/** Opens from any Blade .filemanager-select, scoped to its caller's hidden field and collection. */
function openFromTrigger(event: MouseEvent): void {
    const trigger = (event.target as Element | null)?.closest<HTMLElement>('.filemanager-select');
    if (!trigger) return;
    event.preventDefault();
    const scope = trigger.closest('form') ?? document;
    const field = Array.from(scope.querySelectorAll<HTMLInputElement>('input[type="hidden"]'))
        .find(candidate => candidate.name === trigger.dataset.input);
    if (field) open(field, { collection: trigger.dataset.collection ?? '' });
}
onMounted(() => document.addEventListener('click', openFromTrigger));
onUnmounted(() => document.removeEventListener('click', openFromTrigger));
</script>

<template>
  <Dialog
    :open="isOpen"
    @update:open="!$event && close()"
  >
    <DialogContent
      class="filemanager-dialog"
      :aria-describedby="undefined"
    >
      <Tabs
        v-if="state.field"
        id="filemanager"
        v-model="state.tab"
        variant="segmented"
        class="min-h-0 flex-1 gap-0"
      >
        <header class="filemanager-header">
          <DialogTitle class="m-0 text-[17px] font-semibold text-foreground max-md:flex-1">
            {{ $t('admin.label.file_manager') }}
          </DialogTitle>
          <TabsList
            v-if="props.canManage"
            class="shrink-0 max-md:order-last max-md:grid max-md:w-full max-md:grid-cols-2"
          >
            <TabsTrigger
              value="upload"
              :disabled="state.busy"
            >
              <i
                class="fas fa-cloud-arrow-up text-xs"
                aria-hidden="true"
              />{{ $t('admin.label.upload_file') }}
            </TabsTrigger>
            <TabsTrigger
              value="library"
              :disabled="state.busy"
            >
              <i
                class="fas fa-photo-film text-xs"
                aria-hidden="true"
              />{{ $t('admin.file_manager.library') }}
            </TabsTrigger>
          </TabsList>
          <button
            type="button"
            class="btn-close ml-auto size-[44px] md:size-9 any-pointer-coarse:size-[44px]"
            :aria-label="$t('admin.label.close')"
            :aria-disabled="state.busy ? 'true' : undefined"
            @click="close"
          />
        </header>
        <TabsContent
          v-if="props.canManage"
          value="upload"
          class="flex min-h-0 flex-1 flex-col overflow-y-auto p-4 md:p-6"
        >
          <AdminFileUpload
            id="file_manager_upload"
            target="library"
            :texts="props.uploadTexts"
            multiple
            @uploaded="uploaded"
            @busy="state.busy = $event"
            @processed="state.tab = 'library'"
          />
        </TabsContent>
        <TabsContent
          v-if="state.libraryOpened"
          value="library"
          force-mount
          :hidden="state.tab !== 'library'"
          class="min-h-0 flex-1 overflow-hidden data-[state=inactive]:hidden"
        >
          <FileManagerGrid
            ref="grid"
            v-model:search-text="state.searchText"
            :initial-id="state.pinnedId"
            :selected-id="state.selectedId ?? undefined"
            :uploaded-id="state.uploadedId"
            :params="state.params"
            :disabled="state.busy"
            :manage="props.canManage"
            @select="state.selectedId = $event"
            @busy="state.busy = $event"
          />
        </TabsContent>
      </Tabs>
      <footer
        class="filemanager-footer"
        :class="{ 'max-md:hidden': state.tab !== 'library' }"
      >
        <FileManagerSelection
          v-if="state.tab === 'library' && grid?.selectedMedia"
          :media="grid.selectedMedia"
          :disabled="state.busy"
          :editable="props.canManage"
          @details="grid.openDetails()"
        />
        <div class="flex gap-2 max-md:w-full md:ml-auto">
          <button
            v-if="state.tab === 'library'"
            type="button"
            class="filemanager-reset"
            :aria-disabled="state.busy ? 'true' : undefined"
            @click="!state.busy && (state.selectedId = null)"
          >
            <i
              class="fas fa-rotate-left text-xs"
              aria-hidden="true"
            /><span class="max-md:sr-only">{{ $t('admin.file_manager.reset_selection') }}</span>
          </button>
          <button
            type="button"
            class="btn btn-outline"
            :class="{ 'max-md:hidden': state.tab === 'library' }"
            :aria-disabled="state.busy ? 'true' : undefined"
            @click="close"
          >
            {{ $t('admin.label.close') }}
          </button>
          <button
            v-if="state.tab === 'library'"
            type="button"
            class="btn btn-primary filemanager-action filemanager-insert"
            :aria-disabled="state.busy ? 'true' : undefined"
            @click="confirm"
          >
            <i
              class="fas fa-check"
              aria-hidden="true"
            />{{ $t('admin.label.insert') }}
          </button>
        </div>
      </footer>
    </DialogContent>
  </Dialog>
</template>
