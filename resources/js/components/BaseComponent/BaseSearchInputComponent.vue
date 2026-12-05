<script setup>
defineProps({
	modelValue: {
		type: String,
		default: ''
	},
	showIcon:{
		type:Boolean,
		default:true
	}

});
const emit = defineEmits(['update:title', 'update:modelValue']);
const updateContent = (event) => {
	emit('update:modelValue', event.target.value);
};
</script>
<template>
  <div class=" group input-group border-1 border-accent hover:border-gray-700 bg-white mb-1 md:mb-4 flex">
    <span
      v-if="showIcon"
      class="search-input-icon input-group-text bg-accent w-[40px] group-hover:bg-black flex justify-center items-center"
    >
      <i class="fa-solid fa-search fa-lg text-white" />
    </span>
    <input
      type="text"
      :value="modelValue"
      :placeholder="$attrs.placeholder"
      class="search-input p-1 md:p-2 w-full"
      @input="updateContent"
    >
  </div>
</template>