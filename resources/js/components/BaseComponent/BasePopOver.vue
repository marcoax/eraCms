<script setup>
defineProps({
	tipTitle: {
		type: String,
		required: true,
	},
});

</script>
<template>
  <div class="form-label-info">
    <Popper
      :content="tipTitle"
      hover
      arrow
    >
      <slot />
    </Popper>
  </div>
</template>
<style>
:root {
  --popper-theme-background-color: #333333;
  --popper-theme-background-color-hover: #333333;
  --popper-theme-text-color: #ffffff;
  --popper-theme-border-width: 0px;
  --popper-theme-border-style: solid;
  --popper-theme-border-radius: 6px;
  --popper-theme-padding: 12px;
  --popper-theme-box-shadow: 0 6px 30px -6px rgba(0, 0, 0, 0.25);
}
</style>

