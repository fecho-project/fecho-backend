import { http } from '@/shared/api/http'
import { t } from '@/i18n'

export function normalizeTrack(raw) {
  return {
    id: raw.id,
    trackId: raw.track_id,
    playlistId: raw.playlist_id,
    name: raw.name,
    author: raw.author,
    duration: raw.duration ?? 0,
    status: raw.status ?? 'ready',
    sourceType: raw.source_type ?? null,
    sourceId: raw.source_id ?? null,
    sourceUrl: raw.source_url ?? null,
    coverId: raw.cover_id ?? null,
    ownCover: Boolean(raw.own_cover),
    file: raw.file ? {
      format: raw.file.format,
      mime: raw.file.mime,
      size: raw.file.size,
      bitrate: raw.file.bitrate,
      sampleRate: raw.file.sample_rate,
      channels: raw.file.channels,
    } : null,
    position: raw.position ?? 0,
    tagIds: raw.tag_ids ?? [],
    createdAt: raw.created_at,
    updatedAt: raw.updated_at,
    searchKey: `${raw.name} ${raw.author}`.toLowerCase(),
  }
}

export async function fetchTracks(params = {}) {
  const response = await http.get('/my/tracks', { params })
  return response.data.data.map(normalizeTrack)
}

export async function uploadTrack(file, playlistIds, onProgress, author = t('common.unknownAuthor')) {
  const form = new FormData()
  form.append('audio', file)
  form.append('author', author)

  for (const id of playlistIds ?? []) {
    form.append('playlist_ids[]', id)
  }

  const response = await http.post('/my/tracks', form, {
    timeout: 0,
    onUploadProgress: (e) => {
      if (e.total) onProgress?.(Math.round((e.loaded / e.total) * 100))
    },
  })

  return normalizeTrack(response.data.data)
}

export async function updateTrack(id, patch) {
  const response = await http.put(`/my/tracks/${id}`, patch)

  const raw = response.data?.data
  if (!raw) return null

  return normalizeTrack(raw)
}

export async function deleteTracks(ids) {
  await http.delete('/my/tracks', { data: { ids } })
}

export async function moveTrack(id, afterId) {
  await http.put(`/my/tracks/${id}/position`, { after_id: afterId })
}

export async function setTrackTags(id, tagIds) {
  const response = await http.put(`/my/tracks/${id}/tags`, { tag_ids: tagIds })
  return response.data.data.tag_ids
}

export async function importTrack(source, sourceId, playlistIds) {
  const response = await http.post('/my/tracks/import', {
    source,
    source_id: sourceId,
    playlist_ids: playlistIds,
  })
  return response.data.data.map(normalizeTrack)
}

export async function copyTracks(ids, playlistIds) {
  const response = await http.post('/my/tracks/copy', { ids, playlist_ids: playlistIds })
  return response.data.data.added
}

export async function downloadTrack(track) {
  const response = await http.get(`/my/tracks/${encodeURIComponent(track.id)}/audio`, {
    params: { download: 1 },
    responseType: 'blob',
    timeout: 0,
  })

  const disposition = response.headers['content-disposition'] ?? ''
  const match = disposition.match(/filename\*=utf-8''([^;]+)/i)
  const name = match ? decodeURIComponent(match[1]) : `${track.author} - ${track.name}.mp3`

  const url = URL.createObjectURL(response.data)
  const link = document.createElement('a')
  link.href = url
  link.download = name
  document.body.append(link)
  link.click()
  link.remove()
  setTimeout(() => URL.revokeObjectURL(url), 10000)
}

export async function bulkTags(ids, add, remove) {
  await http.post('/my/tracks/tags', { ids, add, remove })
}
