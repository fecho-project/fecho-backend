import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fetchSync } from '@/shared/api/sync'
import { useLibraryStore } from '@/stores/library'
import { usePlaylistsStore } from '@/stores/playlists'
import { useTagsStore } from '@/stores/tags'
import { usePlayerStore } from '@/stores/player'
import { t } from '@/i18n'

export const useSyncStore = defineStore('sync', () => {
  const cursor = ref(null)
  const loaded = ref(false)
  const loading = ref(false)
  const error = ref('')

  let running = null
  let again = false

  function pull() {
    if (running) {
      again = true
      return running
    }

    running = (async () => {
      do {
        again = false
        await once()
      } while (again)
    })().finally(() => { running = null })

    return running
  }

  async function once() {
    loading.value = true

    try {
      const data = await fetchSync(cursor.value)
      apply(data)
      cursor.value = data.cursor
      loaded.value = true
      error.value = ''
    } catch (e) {
      error.value = t('music.syncFailed')
    } finally {
      loading.value = false
    }
  }

  function apply(data) {
    useLibraryStore().applySync(data.tracks, data.deleted.tracks, data.full)
    usePlaylistsStore().applySync(data.playlists, data.folders, data.deleted, data.full)
    useTagsStore().applySync(data.tags, data.deleted.tags, data.full)
    recount()

    const library = useLibraryStore()
    const playlistIds = new Set(usePlaylistsStore().list.map((p) => p.id))
    const orphanRows = library.all.filter((t) => !playlistIds.has(t.playlistId)).map((t) => t.id)
    if (orphanRows.length) {
      library.removeLocal(orphanRows)
      recount()
    }

    const goneRows = [...data.deleted.tracks, ...orphanRows]
    if (goneRows.length) usePlayerStore().dropTracks(goneRows)
  }

  function ensure() {
    return loaded.value || running ? running ?? Promise.resolve() : pull()
  }

  function recount() {
    const library = useLibraryStore()
    const playlists = usePlaylistsStore()
    const tags = useTagsStore()

    const perPlaylist = new Map()
    const perTag = new Map()

    for (const row of library.all) {
      perPlaylist.set(row.playlistId, (perPlaylist.get(row.playlistId) ?? 0) + 1)
      for (const tagId of row.tagIds) {
        if (!perTag.has(tagId)) perTag.set(tagId, new Set())
        perTag.get(tagId).add(row.trackId)
      }
    }

    playlists.list = playlists.list.map((p) => ({ ...p, tracksCount: perPlaylist.get(p.id) ?? 0 }))

    const perFolder = new Map()
    for (const p of playlists.list) {
      if (p.folderId) perFolder.set(p.folderId, (perFolder.get(p.folderId) ?? 0) + 1)
    }
    playlists.folders = playlists.folders.map((f) => ({ ...f, playlistsCount: perFolder.get(f.id) ?? 0 }))

    tags.list = tags.list.map((t) => ({ ...t, tracksCount: perTag.get(t.id)?.size ?? 0 }))
  }

  let timer = null
  function pullSoon(delay = 250) {
    clearTimeout(timer)
    timer = setTimeout(pull, delay)
  }

  function reset() {
    clearTimeout(timer)
    cursor.value = null
    loaded.value = false
    error.value = ''

    useLibraryStore().applySync([], [], true)
    useLibraryStore().setScope(null)
    usePlaylistsStore().applySync([], [], {}, true)
    useTagsStore().applySync([], [], true)
  }

  return { cursor, loaded, loading, error, pull, pullSoon, ensure, recount, reset }
})
