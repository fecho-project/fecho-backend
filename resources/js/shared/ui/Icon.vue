<script setup>
import { computed } from 'vue'
import * as LucideIcons from 'lucide-vue-next'

const props = defineProps({
  name: {
    type: String,
    required: true
  },
  size: {
    type: [Number, String],
    default: 20
  },
  strokeWidth: {
    type: [Number, String],
    default: 1.2
  }
})

const iconComponent = computed(() => {
  const formattedName = props.name
    .split('-')
    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
    .join('')

  return LucideIcons[formattedName]
})
</script>

<template>
  <component
    :is="iconComponent"
    v-if="iconComponent"
    :size="size"
    :stroke-width="strokeWidth"
    class="app-icon"
  />
  <span v-else class="icon-error" style="color: red;" title="Иконка не найдена">?</span>
</template>

<style scoped>
.app-icon {
  vertical-align: middle;
  display: inline-block;
  margin-bottom: 2px;
}
</style>
