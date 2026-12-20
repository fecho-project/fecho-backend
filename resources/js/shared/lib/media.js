import { ref } from 'vue'

export const MOBILE_QUERY = '(max-width: 760px)'

function watchMedia(query) {
  const list = window.matchMedia(query)
  const matches = ref(list.matches)
  list.addEventListener('change', (event) => { matches.value = event.matches })
  return matches
}

export const isMobile = watchMedia(MOBILE_QUERY)
export const isTouch = watchMedia('(hover: none)')
