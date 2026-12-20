import { http } from '@/shared/api/http'

const MAX_CACHED = 400

const cache = new Map()

export function loadImage(id, size = 128) {
  const key = `${id}:${size}`

  if (cache.has(key)) {
    const hit = cache.get(key)
    cache.delete(key)
    cache.set(key, hit)
    return hit
  }

  const promise = http
    .get(`/images/${encodeURIComponent(id)}/${size}`, { responseType: 'blob' })
    .then((response) => URL.createObjectURL(response.data))

  promise.catch(() => cache.delete(key))

  cache.set(key, promise)
  trim()

  return promise
}

function trim() {
  while (cache.size > MAX_CACHED) {
    const [oldestKey, oldest] = cache.entries().next().value
    cache.delete(oldestKey)
    oldest.then((url) => URL.revokeObjectURL(url), () => {})
  }
}
