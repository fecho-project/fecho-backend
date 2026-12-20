<script setup>
import { t } from '@/i18n'

</script>

<template>
  <div class="loader" role="status" :aria-label="t('common.loading')">
    <span class="ring" />
  </div>
</template>

<style scoped lang="scss">
@keyframes spin {
  to { transform: rotate(360deg); }
}

@keyframes loader-in {
  0%, 60% { opacity: 0; }
}

.loader {
  position: absolute;
  inset: 0;
  z-index: 2;
  display: grid;
  place-items: center;
  pointer-events: none;
  animation: loader-in .5s ease-out;
}

.ring {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  border: 2.5px solid var(--accent-soft);
  border-top-color: var(--accent);
  animation: spin .8s linear infinite;
}
</style>
