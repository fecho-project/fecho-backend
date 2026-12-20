import { t, tp, intl } from '@/i18n'

export function formatTime(seconds) {
  const total = Math.floor(seconds || 0)
  const min = Math.floor(total / 60)
  const sec = total % 60

  return `${min}:${String(sec).padStart(2, '0')}`
}

export function formatSize(bytes) {
  const mb = (bytes || 0) / 1024 / 1024
  return t('common.mb', { n: mb.toLocaleString(intl(), { minimumFractionDigits: 1, maximumFractionDigits: 1 }) })
}

export function formatDate(iso) {
  if (!iso) return '—'

  return new Date(iso).toLocaleDateString(intl(), {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

export function plural(n, key) {
  return tp(n, key)
}

export const TRACKS = 'tracks'
export const PLAYLISTS = 'playlists'
export const FOLDERS = 'folders'
export const TAGS = 'tags'
