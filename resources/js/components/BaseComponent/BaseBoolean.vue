
<script lang="ts">
export default {
	name: 'CatalogueListTableRow',
	inheritAttrs: false
};
</script>

<script setup lang="ts">

import { ref} from 'vue';

interface Props{
  status:number|boolean;
}
const props =defineProps<Props>();

const curStatus = ref<number|boolean>(props.status); 
</script>

<template>
  <div>
    <i
      v-if="curStatus"
      class="fa-solid fa-circle-check fa-lg text-success"
    />
    <i
      v-else
      class="fa-solid fa-circle-xmark fa-lg text-danger"
    />
  </div>
</template>
