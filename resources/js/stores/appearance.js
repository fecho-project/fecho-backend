import { defineStore } from 'pinia'
import { reactive, watch } from 'vue'

const STORAGE_KEY = 'fecho.appearance'

export const DEFAULT_ACCENT = '#9466ff'

export const ACCENTS = ['#9466ff', '#4f8cff', '#19b39b', '#3fbf5f', '#f2b632', '#ff7a3d', '#ef4d5a', '#ff5fa2']

function defaults() {
  return { theme: 'dark', accent: DEFAULT_ACCENT }
}

function load() {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY))
    if (saved) return { ...defaults(), ...saved }
  } catch {
  }
  return defaults()
}

function textOn(hex) {
  const n = parseInt(hex.slice(1), 16)
  const channel = (c) => {
    const v = c / 255
    return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4
  }
  const lum = 0.2126 * channel((n >> 16) & 255) + 0.7152 * channel((n >> 8) & 255) + 0.0722 * channel(n & 255)
  return lum > 0.5 ? '#141414' : '#ffffff'
}

export const useAppearanceStore = defineStore('appearance', () => {
  const settings = reactive(load())

  function apply() {
    const root = document.documentElement
    root.dataset.theme = settings.theme
    root.style.setProperty('--accent', settings.accent)
    root.style.setProperty('--on-accent', textOn(settings.accent))
    document.querySelector('meta[name="theme-color"]')
      ?.setAttribute('content', getComputedStyle(root).getPropertyValue('--bg').trim())
  }

  function resetAccent() {
    settings.accent = DEFAULT_ACCENT
  }

  watch(settings, () => {
    apply()
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(settings))
    } catch {
    }
  }, { deep: true })

  apply()

  return { settings, resetAccent }
})
