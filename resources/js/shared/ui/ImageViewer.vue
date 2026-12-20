<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import Icon from '@/shared/ui/Icon.vue'
import { loadImage } from '@/shared/lib/images'
import { t } from '@/i18n'

const props = defineProps({
  imageId: { type: String, required: true },
})

const emit = defineEmits(['close'])

const MIN = 1
const MAX = 8

const url = ref(null)
const scale = ref(1)
const x = ref(0)
const y = ref(0)
const dragging = ref(false)

loadImage(props.imageId, 512).then((loaded) => { url.value = loaded }).catch(() => emit('close'))

const transform = computed(() => `translate(${x.value}px, ${y.value}px) scale(${scale.value})`)

function zoomTo(next, cx = window.innerWidth / 2, cy = window.innerHeight / 2) {
  next = Math.min(MAX, Math.max(MIN, next))
  const px = cx - window.innerWidth / 2
  const py = cy - window.innerHeight / 2
  const k = next / scale.value
  x.value = px - (px - x.value) * k
  y.value = py - (py - y.value) * k
  scale.value = next
  if (next === 1) { x.value = 0; y.value = 0 }
}

function onWheel(event) {
  zoomTo(scale.value * (event.deltaY < 0 ? 1.2 : 1 / 1.2), event.clientX, event.clientY)
}

function onDouble(event) {
  zoomTo(scale.value > 1 ? 1 : 2.5, event.clientX, event.clientY)
}

const pointers = new Map()
let last = null
let pinch = null
let moved = false

function center() {
  const [a, b] = [...pointers.values()]
  return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2, dist: Math.hypot(a.x - b.x, a.y - b.y) }
}

function onDown(event) {
  event.currentTarget.setPointerCapture(event.pointerId)
  pointers.set(event.pointerId, { x: event.clientX, y: event.clientY })
  moved = false

  if (pointers.size === 2) {
    pinch = { dist: center().dist, scale: scale.value }
    last = null
  } else {
    last = { x: event.clientX, y: event.clientY }
    dragging.value = true
  }
}

function onMove(event) {
  if (!pointers.has(event.pointerId)) return
  pointers.set(event.pointerId, { x: event.clientX, y: event.clientY })

  if (pinch && pointers.size === 2) {
    const c = center()
    zoomTo(pinch.scale * (c.dist / pinch.dist), c.x, c.y)
    moved = true
    return
  }

  if (!last) return
  const dx = event.clientX - last.x
  const dy = event.clientY - last.y
  if (Math.abs(dx) + Math.abs(dy) > 2) moved = true
  last = { x: event.clientX, y: event.clientY }

  if (scale.value > 1) {
    x.value += dx
    y.value += dy
  }
}

function onUp(event) {
  pointers.delete(event.pointerId)
  if (pointers.size < 2) pinch = null
  if (pointers.size === 0) {
    dragging.value = false
    last = null
  }
}

function onBackdropClick(event) {
  if (moved) return
  if (event.target.tagName !== 'IMG') emit('close')
}

function onKey(event) {
  if (event.key === 'Escape') {
    event.stopImmediatePropagation()
    emit('close')
  }
  if (event.key === '+' || event.key === '=') zoomTo(scale.value * 1.25)
  if (event.key === '-') zoomTo(scale.value / 1.25)
}

onMounted(() => window.addEventListener('keydown', onKey, true))
onUnmounted(() => window.removeEventListener('keydown', onKey, true))
</script>

<template>
  <Teleport to="body">
    <div
      class="viewer"
      :class="{ dragging, zoomed: scale > 1 }"
      @wheel.prevent="onWheel"
      @pointerdown="onDown"
      @pointermove="onMove"
      @pointerup="onUp"
      @pointercancel="onUp"
      @click="onBackdropClick"
      @dblclick="onDouble"
    >
      <img v-if="url" :src="url" alt="" draggable="false" :style="{ transform }">

      <div class="tools" @pointerdown.stop @click.stop @dblclick.stop>
        <button type="button" :title="t('viewer.zoomOut')" :disabled="scale <= MIN" @click="zoomTo(scale / 1.5)">
          <Icon name="zoom-out" :size="18" stroke-width="1.8" />
        </button>
        <span class="level">{{ Math.round(scale * 100) }}%</span>
        <button type="button" :title="t('viewer.zoomIn')" :disabled="scale >= MAX" @click="zoomTo(scale * 1.5)">
          <Icon name="zoom-in" :size="18" stroke-width="1.8" />
        </button>
        <button type="button" :title="t('common.close')" @click="emit('close')">
          <Icon name="x" :size="18" stroke-width="1.8" />
        </button>
      </div>
    </div>
  </Teleport>
</template>

<style scoped lang="scss">
@keyframes viewer-in {
  from { opacity: 0; }
}

.viewer {
  position: fixed;
  inset: 0;
  z-index: 100;
  display: grid;
  place-items: center;
  background: var(--viewer-bg);
  overflow: hidden;
  touch-action: none;
  user-select: none;
  cursor: zoom-out;
  animation: viewer-in .18s ease-out;

  img {
    width: min(92vw, 92dvh);
    height: min(92vw, 92dvh);
    object-fit: contain;
    border-radius: 6px;
    image-rendering: auto;
    cursor: zoom-in;
    transition: transform .12s ease-out;
    will-change: transform;
  }

  &.zoomed img { cursor: grab; }
  &.dragging img { cursor: grabbing; transition: none; }
}

.tools {
  position: absolute;
  top: calc(12px + env(safe-area-inset-top));
  right: 12px;
  display: flex;
  align-items: center;
  gap: 2px;
  padding: 4px;
  border-radius: 12px;
  background: var(--viewer-panel);
  color: var(--viewer-text);
  cursor: default;

  button {
    width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    border-radius: 9px;

    svg { margin: 0; }

    &:hover:not(:disabled) { background: var(--viewer-hover); }
    &:disabled { opacity: .35; }
  }
}

.level {
  min-width: 44px;
  text-align: center;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  color: var(--viewer-dim);
}
</style>
