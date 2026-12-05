<script setup lang="ts">
import { Toaster } from 'vue-sonner';
import 'vue-sonner/style.css';

/**
 * Rich colors read these variables; point them at the status tokens.
 * The website's --destructive-foreground equals --destructive, so errors take --primary-foreground (white on both).
 */
const statusColors = {
  '--success-bg': 'var(--success)',
  '--success-border': 'var(--success)',
  '--success-text': 'var(--success-foreground)',
  '--error-bg': 'var(--destructive)',
  '--error-border': 'var(--destructive)',
  '--error-text': 'var(--primary-foreground)',
  '--warning-bg': 'var(--warning)',
  '--warning-border': 'var(--warning)',
  '--warning-text': 'var(--warning-foreground)',
  '--info-bg': 'var(--info)',
  '--info-border': 'var(--info)',
  '--info-text': 'var(--info-foreground)',
};
</script>

<template>
  <Toaster
    class="app-toaster"
    position="top-right"
    :duration="5000"
    theme="light"
    rich-colors
    close-button
    :style="statusColors"
  />
</template>

<style>
.app-toaster[data-sonner-toaster] [data-sonner-toast][data-styled='true'] [data-close-button] {
  width: 24px;
  height: 24px;
}

.app-toaster[data-sonner-toaster] [data-close-button] svg {
  stroke-width: 3;
}
</style>
