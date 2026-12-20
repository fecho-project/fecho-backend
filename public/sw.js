const STORE = 'fecho-stream-auth'
const KEY = '/__fecho_stream_auth'

let auth = null

async function loadAuth() {
  if (auth) return auth

  const cache = await caches.open(STORE)
  const saved = await cache.match(KEY)
  auth = saved ? await saved.json() : { token: '', apiBase: '' }
  return auth
}

async function saveAuth(value) {
  auth = value
  const cache = await caches.open(STORE)
  await cache.put(KEY, new Response(JSON.stringify(value)))
}

self.addEventListener('install', () => self.skipWaiting())
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()))

self.addEventListener('message', (event) => {
  if (event.data?.type !== 'stream-auth') return

  event.waitUntil(
    saveAuth({ token: event.data.token || '', apiBase: event.data.apiBase || '' })
      .then(() => event.ports[0]?.postMessage('ok')),
  )
})

function isStreamRequest(request) {
  if (request.method !== 'GET') return false
  const { pathname } = new URL(request.url)
  return pathname.includes('/api/') && pathname.endsWith('/audio')
}

async function withToken(request) {
  const { token, apiBase } = await loadAuth()

  if (!token || !apiBase || !request.url.startsWith(apiBase)) {
    return fetch(request)
  }

  const headers = new Headers({ Authorization: `Bearer ${token}` })
  const range = request.headers.get('Range')
  if (range) headers.set('Range', range)

  try {
    return await fetch(request.url, { headers, mode: 'cors', credentials: 'omit' })
  } catch (error) {
    return new Response(`fecho sw: ${error.message}`, { status: 502 })
  }
}

self.addEventListener('fetch', (event) => {
  if (isStreamRequest(event.request)) {
    event.respondWith(withToken(event.request))
  }
})
