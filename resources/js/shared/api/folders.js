import { http } from '@/shared/api/http'

export function normalizeFolder(raw) {
  return {
    id: raw.id,
    name: raw.name,
    playlistsCount: raw.playlists_count ?? 0,
    coverId: raw.cover_id ?? null,
    createdAt: raw.created_at,
    updatedAt: raw.updated_at,
  }
}

export async function fetchFolders() {
  const response = await http.get('/my/folders')
  return response.data.data.map(normalizeFolder)
}

export async function createFolder(name) {
  const response = await http.post('/my/folders', { name })
  return normalizeFolder(response.data.data)
}

export async function updateFolder(id, name) {
  const response = await http.put(`/my/folders/${id}`, { name })
  return normalizeFolder(response.data.data)
}

export async function deleteFolder(id) {
  await http.delete(`/my/folders/${id}`)
}
