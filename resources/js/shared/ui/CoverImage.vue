<script setup>
import { ref, watch } from 'vue'
import { loadImage } from '@/shared/lib/images'

const props = defineProps({
  id: { type: String, default: null },
  src: { type: String, default: null },
  size: { type: Number, default: 128 },
})

const url = ref(null)

watch(() => [props.id, props.src, props.size], async ([id, src, size]) => {
  url.value = src ?? null
  if (!id || src) return

  try {
    const loaded = await loadImage(id, size)
    if (props.id === id && props.size === size) url.value = loaded
  } catch {
    url.value = null
  }
}, { immediate: true })
</script>

<template>
  <img v-if="url" :src="url" alt="" class="cover-image" draggable="false">
</template>

<style scoped>
.cover-image {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: inherit;
}
</style>
