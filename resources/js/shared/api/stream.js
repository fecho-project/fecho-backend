import { API_URL } from '@/shared/lib/config'

const API_BASE = new URL(API_URL, location.origin).href

function apiUrl(path) {
  return new URL(path.replace(/^\//, ''), API_BASE).href
}

export function trackStreamUrl(track, { viaWorld = false } = {}) {
  const url = apiUrl(`my/tracks/${encodeURIComponent(track.id)}/audio`)
  return viaWorld ? `${url}?via=world` : url
}

export function worldStreamUrl(source, sourceId) {
  return apiUrl(`world/sources/${encodeURIComponent(source)}/tracks/${encodeURIComponent(sourceId)}/audio`)
}

let ready = Promise.resolve()

async function sendToken(token) {
  const registration = await navigator.serviceWorker.ready
  const worker = registration.active
  if (!worker) return

  await new Promise((resolve) => {
    const channel = new MessageChannel()
    channel.port1.onmessage = () => resolve()
    worker.postMessage({ type: 'stream-auth', token, apiBase: API_BASE }, [channel.port2])
    setTimeout(resolve, 2000)
  })
}

function waitForController() {
  if (navigator.serviceWorker.controller) return Promise.resolve()

  return new Promise((resolve) => {
    navigator.serviceWorker.addEventListener('controllerchange', () => resolve(), { once: true })
    setTimeout(resolve, 3000)
  })
}

export function initStreamAuth(token) {
  if (!('serviceWorker' in navigator)) {
    console.warn('Service Worker недоступен — аудио по Bearer играть не будет (нужен https или localhost)')
    return
  }

  navigator.serviceWorker.register('/sw.js')
  ready = Promise.all([waitForController(), sendToken(token)]).catch(() => {})
}

export function updateStreamToken(token) {
  if (!('serviceWorker' in navigator)) return
  ready = sendToken(token).catch(() => {})
}

export function streamReady() {
  return ready
}
