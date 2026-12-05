<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
const { t } = useI18n(); // use as global scope
const emit = defineEmits(['changed']);
const props = defineProps({
	dataSet: {
		type: Object,
		required: true,
	}
});
const shouldPaginate = computed(() => props.dataSet.last_page > 1);

const notFound = computed(() => props.dataSet.total < 1);

const broadcast = (url) => {
	if (url != null) {
		updateUrl();
		emit('changed', url);
	}
};
const updateUrl = () => history.pushState(null, null, '?page=' + props.dataSet.current_page);

</script>
<template>
  <nav>
    <ul
      v-if="shouldPaginate"
      class="pagination"
    >
      <li
        v-for="(link,index) of dataSet.links"
        :key="'paginator_'+index"
        class="page-item"
        :class="{ active: link.active, disabled: !link.url }"
      >
        <a
          class="page-link"
          @click.prevent="broadcast(link.url)"
          v-html="link.label"
        />
      </li>
    </ul>
    <h4
      v-if="notFound"
      class="text-center bg-gray-100 p-2 text-primary rounded-md"
    >
      {{ t('website.no_item_found') }}
    </h4>
  </nav>
</template>
