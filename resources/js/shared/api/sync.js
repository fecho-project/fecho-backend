import { http } from '@/shared/api/http'
import { normalizeTrack } from '@/shared/api/tracks'
import { normalizePlaylist } from '@/shared/api/playlists'
import { normalizeFolder } from '@/shared/api/folders'
import { normalizeTag } from '@/shared/api/tags'

export async function fetchSync(since) {
  const response = await http.get('/my/sync', {
    params: since ? { since } : {},
    timeout: 0,
  })

  const data = response.data
  const deleted = data.deleted ?? {}

  return {
    cursor: data.cursor,
    full: Boolean(data.full),
    tracks: data.tracks.map(normalizeTrack),
    playlists: data.playlists.map(normalizePlaylist),
    folders: data.folders.map(normalizeFolder),
    tags: data.tags.map(normalizeTag),
    deleted: {
      tracks: deleted.tracks ?? [],
      playlists: deleted.playlists ?? [],
      folders: deleted.folders ?? [],
      tags: deleted.tags ?? [],
    },
  }
}

export function mergeById(list, changed, deletedIds, full) {
  if (full) return changed

  const byId = new Map(list.map((item) => [item.id, item]))
  for (const id of deletedIds) byId.delete(id)
  for (const item of changed) byId.set(item.id, item)

  return [...byId.values()]
}
