import { ref, watch, onUnmounted } from 'vue'

export function useVirtualList(listEl, count, rowHeight, overscan = 12) {
  const range = ref({ start: 0, end: 40 })
  let scroller = null
  let resizeObserver = null

  function measure() {
    if (!listEl.value || !scroller) return

    const offset = listEl.value.getBoundingClientRect().top - scroller.getBoundingClientRect().top
    const viewTop = Math.max(0, -offset)
    const total = count()

    const start = Math.max(0, Math.floor(viewTop / rowHeight) - overscan)
    const end = Math.min(total, Math.ceil((viewTop + scroller.clientHeight) / rowHeight) + overscan)

    if (start !== range.value.start || end !== range.value.end) {
      range.value = { start, end }
    }
  }

  function attach(el) {
    detach()
    if (!el) return

    scroller = el.closest('.main') ?? document.scrollingElement
    scroller.addEventListener('scroll', measure, { passive: true })
    resizeObserver = new ResizeObserver(measure)
    resizeObserver.observe(scroller)
    measure()
  }

  function detach() {
    scroller?.removeEventListener('scroll', measure)
    resizeObserver?.disconnect()
    scroller = null
    resizeObserver = null
  }

  watch(listEl, attach)
  watch(count, () => requestAnimationFrame(measure))
  onUnmounted(detach)

  return { range, measure }
}
