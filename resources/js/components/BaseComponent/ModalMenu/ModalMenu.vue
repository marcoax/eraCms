<script setup lang="ts">
import LocaleMenu from "./LocaleMenu.vue";
import ContentMenu from "./ContentMenu.vue";
</script>
<template>
  <div class="flex flex-wrap items-start justify-between gap-4 pb-4">
    <div class="min-w-0">
      <content-menu />
    </div>
    <div>
      <locale-menu />
    </div>
  </div>
</template>
