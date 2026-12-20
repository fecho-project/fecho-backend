import { ref, onUnmounted } from 'vue'

const HOLD_MS = 190
const MOVE_TOLERANCE = 8
const EDGE = 64
const MAX_SCROLL = 18

export function useRowDrag({ listEl, items, rowHeight, enabled, onDrop }) {
  const drag = ref(null)

  let timer = null
  let start = null
  let grab = 0
  let pointerY = 0
  let scroller = null
  let frame = null
  let suppressUntil = 0

  function clearHold() {
    clearTimeout(timer)
    timer = null
    start = null
  }

  function update() {
    if (!drag.value || !listEl.value) return

    const top = listEl.value.getBoundingClientRect().top
    const count = items().length
    const { from } = drag.value
    const ghostY = Math.min(Math.max(pointerY - top - grab, 0), (count - 1) * rowHeight)
    const slot = Math.min(Math.max(Math.round(ghostY / rowHeight), 0), count - 1)

    const lineY = slot === from ? null : (slot < from ? slot : slot + 1) * rowHeight

    drag.value = { ...drag.value, ghostY, slot, lineY }
  }

  function tick() {
    if (!drag.value) return

    const box = scroller.getBoundingClientRect()
    let delta = 0
    if (pointerY < box.top + EDGE) delta = -MAX_SCROLL * (1 - (pointerY - box.top) / EDGE)
    else if (pointerY > box.bottom - EDGE) delta = MAX_SCROLL * (1 - (box.bottom - pointerY) / EDGE)

    if (delta) {
      scroller.scrollTop += Math.max(-MAX_SCROLL, Math.min(MAX_SCROLL, delta))
      update()
    }

    frame = requestAnimationFrame(tick)
  }

  function begin() {
    const list = items()
    const from = list.findIndex((t) => t.id === start.id)
    if (from === -1) return clearHold()

    const top = listEl.value.getBoundingClientRect().top
    grab = start.y - top - from * rowHeight
    pointerY = start.y
    scroller = listEl.value.closest('.main') ?? document.scrollingElement

    try { listEl.value.setPointerCapture(start.pointerId) } catch { }
    navigator.vibrate?.(12)
    window.getSelection()?.removeAllRanges()

    drag.value = { id: start.id, from, ghostY: from * rowHeight, slot: from, lineY: null }
    suppressUntil = Infinity
    update()
    frame = requestAnimationFrame(tick)
    timer = null
  }

  function finish(commit) {
    cancelAnimationFrame(frame)
    const d = drag.value
    drag.value = null
    suppressUntil = Date.now() + 400

    if (!commit || !d) return

    if (d.slot === d.from) return

    const rest = items().filter((t) => t.id !== d.id)
    onDrop(d.id, d.slot === 0 ? null : rest[d.slot - 1].id)
  }

  function onPointerDown(event) {
    if (!enabled() || drag.value) return
    if (event.pointerType === 'mouse' && event.button !== 0) return
    if (event.target.closest('button')) return

    const row = event.target.closest('[data-id]')
    if (!row) return

    start = { x: event.clientX, y: event.clientY, id: row.dataset.id, pointerId: event.pointerId }
    timer = setTimeout(begin, HOLD_MS)
  }

  function onPointerMove(event) {
    if (drag.value) {
      pointerY = event.clientY
      update()
      return
    }

    if (start && Math.hypot(event.clientX - start.x, event.clientY - start.y) > MOVE_TOLERANCE) {
      clearHold()
    }
  }

  function onPointerUp() {
    if (drag.value) finish(true)
    else clearHold()
  }

  function onPointerCancel() {
    if (drag.value) finish(false)
    else clearHold()
  }

  function onTouchMove(event) {
    if (drag.value) event.preventDefault()
  }

  function onKey(event) {
    if (event.key === 'Escape' && drag.value) finish(false)
  }

  let bound = null

  function bind(el) {
    unbind()
    if (!el) return
    bound = el
    el.addEventListener('pointerdown', onPointerDown)
    el.addEventListener('pointermove', onPointerMove)
    el.addEventListener('pointerup', onPointerUp)
    el.addEventListener('pointercancel', onPointerCancel)
    el.addEventListener('touchmove', onTouchMove, { passive: false })
    window.addEventListener('keydown', onKey)
  }

  function unbind() {
    if (!bound) return
    bound.removeEventListener('pointerdown', onPointerDown)
    bound.removeEventListener('pointermove', onPointerMove)
    bound.removeEventListener('pointerup', onPointerUp)
    bound.removeEventListener('pointercancel', onPointerCancel)
    bound.removeEventListener('touchmove', onTouchMove)
    window.removeEventListener('keydown', onKey)
    bound = null
  }

  onUnmounted(() => {
    clearHold()
    cancelAnimationFrame(frame)
    unbind()
  })

  return {
    drag,
    bind,
    isSuppressed: () => Date.now() < suppressUntil,
  }
}
