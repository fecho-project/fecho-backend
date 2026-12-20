<script setup>
import SpectrumCanvas from './SpectrumCanvas.vue'
import { useSpectrumSettings } from './settings'

const settings = useSpectrumSettings()
</script>

<template>
  <SpectrumCanvas v-if="settings.enabled" />
</template>
