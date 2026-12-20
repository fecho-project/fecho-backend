import { ref, watch } from 'vue'
import ru from './ru'
import en from './en'
import su from './su'
import old from './old'

const STORAGE_KEY = 'fecho.locale'

export const LOCALES = [
  { id: 'ru', label: 'Русский', intl: 'ru-RU' },
  { id: 'en', label: 'English', intl: 'en-US' },
  { id: 'su', label: 'Советский', intl: 'ru-RU' },
  { id: 'old', label: 'Дореформенный', intl: 'ru-RU' },
]

const DICTS = { ru, en, su, old }

function load() {
  try {
    const saved = localStorage.getItem(STORAGE_KEY)
    if (saved && DICTS[saved]) return saved
  } catch {
  }
  return 'ru'
}

export const locale = ref(load())

export function intl() {
  return LOCALES.find((l) => l.id === locale.value)?.intl ?? 'ru-RU'
}

watch(locale, (value) => {
  document.documentElement.lang = value === 'en' ? 'en' : 'ru'
  try {
    localStorage.setItem(STORAGE_KEY, value)
  } catch {
  }
}, { immediate: true })

function lookup(dict, key) {
  let node = dict
  for (const part of key.split('.')) {
    node = node?.[part]
    if (node === undefined) return undefined
  }
  return node
}

function fill(text, params) {
  if (!params) return text
  return text.replace(/\{(\w+)\}/g, (match, name) => (name in params ? params[name] : match))
}

export function t(key, params) {
  const text = lookup(DICTS[locale.value], key) ?? lookup(ru, key)
  if (typeof text !== 'string') return key
  return fill(text, params)
}

export function tp(n, key) {
  const forms = lookup(DICTS[locale.value], `plural.${key}`) ?? lookup(ru, `plural.${key}`)
  const kind = new Intl.PluralRules(intl()).select(n)
  const word = forms[kind] ?? forms.other ?? forms.many
  return `${n.toLocaleString(intl())} ${word}`
}
