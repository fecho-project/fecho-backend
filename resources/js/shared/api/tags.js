import { http } from '@/shared/api/http'

export function normalizeTag(raw) {
  return {
    id: raw.id,
    name: raw.name,
    color: raw.color,
    tracksCount: raw.tracks_count ?? 0,
    createdAt: raw.created_at,
    updatedAt: raw.updated_at,
  }
}

export async function fetchTags() {
  const response = await http.get('/my/tags')
  return response.data.data.map(normalizeTag)
}

export async function createTag({ name, color }) {
  const response = await http.post('/my/tags', { name, color })
  return normalizeTag(response.data.data)
}

export async function updateTag(id, { name, color }) {
  const response = await http.put(`/my/tags/${id}`, { name, color })
  return normalizeTag(response.data.data)
}

export async function deleteTag(id) {
  await http.delete(`/my/tags/${id}`)
}
