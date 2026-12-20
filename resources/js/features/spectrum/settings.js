import { defineStore } from 'pinia'
import { ref, watch } from 'vue'

const KEY = 'fecho.spectrum'

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches

const DEFAULTS = {
  enabled: !reduceMotion,
  opacity: 0.24,
  blur: 22,
  palette: 'track',
}

function loadSaved() {
  try {
    return { ...DEFAULTS, ...JSON.parse(localStorage.getItem(KEY) || '{}') }
  } catch {
    return { ...DEFAULTS }
  }
}

export const useSpectrumSettings = defineStore('spectrum-settings', () => {
  const saved = loadSaved()

  const enabled = ref(saved.enabled)
  const opacity = ref(saved.opacity)
  const blur = ref(saved.blur)
  const palette = ref(saved.palette)

  watch([enabled, opacity, blur, palette], () => {
    localStorage.setItem(KEY, JSON.stringify({
      enabled: enabled.value,
      opacity: opacity.value,
      blur: blur.value,
      palette: palette.value,
    }))
  })

  function reset() {
    enabled.value = DEFAULTS.enabled
    opacity.value = DEFAULTS.opacity
    blur.value = DEFAULTS.blur
    palette.value = DEFAULTS.palette
  }

  return { enabled, opacity, blur, palette, reset }
})
