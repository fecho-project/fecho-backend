<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  x: { type: Number, required: true },
  y: { type: Number, required: true },
  align: { type: String, default: 'start' },
  width: { type: Number, default: null },
})

const emit = defineEmits(['close'])

const box = ref(null)
const style = ref({ visibility: 'hidden', ...widthStyle() })

function widthStyle() {
  if (!props.width) return {}
  return { width: `${props.width}px`, minWidth: '0' }
}

function close() {
  emit('close')
}

function onPointerDown(event) {
  if (box.value && box.value.contains(event.target)) return
  close()
}

function onKey(event) {
  if (event.key !== 'Escape') return

  event.stopPropagation()
  close()
}

onMounted(() => {
  const rect = box.value.getBoundingClientRect()

  let left = props.align === 'end' ? props.x - rect.width : props.x
  let top = props.y

  left = Math.max(8, Math.min(left, window.innerWidth - rect.width - 8))
  top = Math.max(8, Math.min(top, window.innerHeight - rect.height - 8))

  style.value = {
    ...widthStyle(),
    left: `${left}px`,
    top: `${top}px`,
    transformOrigin: props.align === 'end' ? 'top right' : 'top left',
  }

  document.addEventListener('pointerdown', onPointerDown)
  window.addEventListener('keydown', onKey, true)
  window.addEventListener('scroll', close, true)
  window.addEventListener('resize', close)
})

onUnmounted(() => {
  document.removeEventListener('pointerdown', onPointerDown)
  window.removeEventListener('keydown', onKey, true)
  window.removeEventListener('scroll', close, true)
  window.removeEventListener('resize', close)
})
</script>

<template>
  <Teleport to="body">
    <div ref="box" class="menu" :style="style">
      <slot />
    </div>
  </Teleport>
</template>

<style scoped lang="scss">
@keyframes menu-in {
  from {
    opacity: 0;
    transform: translateY(-4px) scale(.97);
  }
}

.menu {
  position: fixed;
  z-index: 80;
  min-width: 228px;
  padding: 6px;
  background: var(--glass);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  border: 1px solid var(--line);
  border-radius: 11px;
  box-shadow: 0 16px 38px var(--shadow);
  animation: menu-in .14s var(--ease-out);
}
</style>
