import { http } from '@/shared/api/http'

export function normalizePlaylist(raw) {
  return {
    id: raw.id,
    name: raw.name,
    isDefault: Boolean(raw.is_default),
    folderId: raw.folder_id ?? null,
    tracksCount: raw.tracks_count ?? 0,
    coverId: raw.cover_id ?? null,
    createdAt: raw.created_at,
    updatedAt: raw.updated_at,
  }
}

export async function fetchPlaylists() {
  const response = await http.get('/my/playlists')
  return response.data.data.map(normalizePlaylist)
}

export async function createPlaylist({ name, folderId }) {
  const response = await http.post('/my/playlists', {
    name,
    folder_id: folderId ?? null,
  })
  return normalizePlaylist(response.data.data)
}

export async function updatePlaylist(id, patch) {
  const body = {}
  if (patch.name !== undefined) body.name = patch.name
  if (patch.folderId !== undefined) body.folder_id = patch.folderId

  const response = await http.put(`/my/playlists/${id}`, body)
  return normalizePlaylist(response.data.data)
}

export async function deletePlaylist(id) {
  await http.delete(`/my/playlists/${id}`)
}
