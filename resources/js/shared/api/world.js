import { http } from '@/shared/api/http'
import { worldStreamUrl } from '@/shared/api/stream'

export async function fetchSources() {
  const response = await http.get('/world/sources')
  return response.data.data.map((raw) => ({ id: raw.id, name: raw.name }))
}

function normalizeFound(raw, source) {
  return {
    id: `world:${source}:${raw.id}`,
    preview: true,
    source,
    sourceId: raw.id,
    name: raw.title,
    author: raw.author ?? null,
    duration: raw.duration ?? null,
    cover: raw.cover_url ?? null,
    pageUrl: raw.page_url ?? null,
    playable: raw.playable !== false,
    inLibrary: Boolean(raw.in_library),
    url: worldStreamUrl(source, raw.id),
  }
}

export async function searchWorld(source, query) {
  const response = await http.get(`/world/sources/${encodeURIComponent(source)}/search`, {
    params: { q: query },
  })
  return response.data.data.map((raw) => normalizeFound(raw, source))
}
