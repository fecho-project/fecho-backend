<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  modelValue: { type: Number, default: 0 },
})

const emit = defineEmits(['update:modelValue', 'commit'])

const el = ref(null)
const dragging = ref(false)
const dragValue = ref(0)

const shown = computed(() => {
  const value = dragging.value ? dragValue.value : props.modelValue
  return Math.min(1, Math.max(0, value || 0))
})

function valueAt(clientX) {
  const rect = el.value.getBoundingClientRect()
  return Math.min(1, Math.max(0, (clientX - rect.left) / rect.width))
}

function onDown(event) {
  if (event.button !== 0) return

  dragging.value = true
  el.value.setPointerCapture(event.pointerId)

  dragValue.value = valueAt(event.clientX)
  emit('update:modelValue', dragValue.value)
}

function onMove(event) {
  if (!dragging.value) return

  dragValue.value = valueAt(event.clientX)
  emit('update:modelValue', dragValue.value)
}

function onUp(event) {
  if (!dragging.value) return

  dragging.value = false
  el.value.releasePointerCapture(event.pointerId)

  emit('commit', dragValue.value)
}
</script>

<template>
  <div
    ref="el"
    class="slider"
    :class="{ dragging }"
    @pointerdown="onDown"
    @pointermove="onMove"
    @pointerup="onUp"
    @pointercancel="onUp"
  >
    <div class="rail">
      <div class="fill" :style="{ width: shown * 100 + '%' }" />
      <span class="knob" :style="{ left: shown * 100 + '%' }" />
    </div>
  </div>
</template>

<style scoped lang="scss">
.slider {
  height: 18px;
  display: flex;
  align-items: center;
  cursor: pointer;
  touch-action: none;
  user-select: none;
}

.rail {
  position: relative;
  width: 100%;
  height: 3px;
  border-radius: 2px;
  background: var(--track);
}

.fill {
  height: 100%;
  border-radius: 2px;
  background: var(--accent);
}

.knob {
  position: absolute;
  top: 50%;
  width: 11px;
  height: 11px;
  border-radius: 50%;
  background: var(--accent);
  transform: translate(-50%, -50%) scale(.5);
  opacity: 0;
  transition: opacity .12s, transform .12s;
}

.slider:hover .knob,
.slider.dragging .knob {
  opacity: 1;
  transform: translate(-50%, -50%) scale(1);
}
</style>
