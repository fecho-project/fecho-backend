import { defineStore } from 'pinia'
import { ref, shallowRef, computed } from 'vue'
import { updateTrack, deleteTracks, setTrackTags, moveTrack } from '@/shared/api/tracks'
import { mergeById } from '@/shared/api/sync'
import { useSyncStore } from '@/stores/sync'

export const MAX_TAG_FILTER = 10

const collator = new Intl.Collator('ru', { sensitivity: 'base', numeric: true })

const COMPARE = {
  name: (a, b) => collator.compare(a.name, b.name),
  author: (a, b) => collator.compare(a.author, b.author),
  duration: (a, b) => a.duration - b.duration,
  created_at: (a, b) => (a.createdAt < b.createdAt ? -1 : a.createdAt > b.createdAt ? 1 : 0),
  position: (a, b) => a.position - b.position || (a.createdAt < b.createdAt ? 1 : a.createdAt > b.createdAt ? -1 : 0),
}

const GAP = 65536

function defaultSort(inPlaylist) {
  return inPlaylist ? { sort: 'position', dir: 'asc' } : { sort: 'created_at', dir: 'desc' }
}

export const useLibraryStore = defineStore('library', () => {
  const sync = useSyncStore()

  const all = shallowRef([])
  const index = computed(() => new Map(all.value.map((t) => [t.id, t])))

  const playlistId = ref(null)

  const search = ref('')
  const tagIds = ref([])
  const sort = ref('created_at')
  const dir = ref('desc')

  const tracks = computed(() => {
    const q = search.value.trim().toLowerCase()
    const tags = tagIds.value

    const filtered = all.value.filter((t) =>
      (!playlistId.value || t.playlistId === playlistId.value)
      && (!q || t.searchKey.includes(q))
      && (tags.length === 0 || tags.every((id) => t.tagIds.includes(id))),
    )

    const compare = COMPARE[sort.value] ?? COMPARE.created_at
    const sign = dir.value === 'asc' ? 1 : -1

    return filtered.sort((a, b) => sign * compare(a, b))
  })

  const scopeTotal = computed(() => (playlistId.value
    ? all.value.reduce((n, t) => n + (t.playlistId === playlistId.value ? 1 : 0), 0)
    : all.value.length))

  const loading = computed(() => sync.loading && !sync.loaded)
  const error = computed(() => (sync.loaded ? '' : sync.error))

  function load() {
    return sync.ensure()
  }

  function setScope(id, withTags = []) {
    playlistId.value = id
    search.value = ''
    tagIds.value = withTags

    if (id || sort.value === 'position') {
      ({ sort: sort.value, dir: dir.value } = defaultSort(Boolean(id)))
    }
  }

  function setSearch(text) {
    search.value = text
  }

  function setTags(ids) {
    tagIds.value = ids.slice(0, MAX_TAG_FILTER)
  }

  function setSort(newSort, newDir) {
    sort.value = newSort
    dir.value = newDir
  }

  function resetFilters() {
    search.value = ''
    tagIds.value = []
    ;({ sort: sort.value, dir: dir.value } = defaultSort(Boolean(playlistId.value)))
  }

  const isDefaultView = computed(() => {
    const d = defaultSort(Boolean(playlistId.value))
    return !search.value.trim() && tagIds.value.length === 0 && sort.value === d.sort && dir.value === d.dir
  })

  async function move(id, afterId) {
    const row = byId(id)
    if (!row) return

    const siblings = all.value
      .filter((t) => t.playlistId === row.playlistId && t.id !== id)
      .sort(COMPARE.position)

    let position
    if (afterId === null) {
      position = (siblings[0]?.position ?? 0) - GAP
    } else {
      const i = siblings.findIndex((t) => t.id === afterId)
      const above = siblings[i].position
      const below = siblings[i + 1]?.position
      position = below === undefined ? above + GAP : (above + below) / 2
    }

    const before = row.position
    upsert({ ...row, position })

    try {
      await moveTrack(id, afterId)
      sync.pullSoon()
    } catch (e) {
      upsert({ ...byId(id), position: before })
      throw e
    }
  }

  function byId(id) {
    return index.value.get(id)
  }

  function upsert(track) {
    if (byId(track.id)) {
      all.value = all.value.map((t) => (t.id === track.id ? { ...t, ...track } : t))
    } else {
      all.value = [...all.value, track]
    }
  }

  function removeLocal(ids) {
    const gone = new Set(ids)
    all.value = all.value.filter((t) => !gone.has(t.id))
  }

  function applySync(changed, deletedIds, full) {
    all.value = mergeById(all.value, changed, deletedIds, full)
  }

  async function update(id, patch) {
    const fresh = await updateTrack(id, patch)
    const track = byId(id)
    if (track) upsert({ ...track, ...(fresh ?? patch) })
    sync.pullSoon()
  }

  async function remove(ids) {
    await deleteTracks(ids)
    removeLocal(ids)
    sync.recount()
    sync.pullSoon()
  }

  async function saveTags(id, newTagIds) {
    const saved = await setTrackTags(id, newTagIds)
    const trackId = byId(id)?.trackId

    all.value = all.value.map((t) =>
      (t.id === id || (trackId && t.trackId === trackId)) ? { ...t, tagIds: [...saved] } : t,
    )
    sync.recount()
    sync.pullSoon()
  }

  function applyBulkTags(trackIds, add, remove) {
    const tracks = new Set(trackIds)
    const removed = new Set(remove)

    all.value = all.value.map((t) => {
      if (!tracks.has(t.trackId)) return t
      const next = t.tagIds.filter((id) => !removed.has(id))
      for (const id of add) if (!next.includes(id)) next.push(id)
      return { ...t, tagIds: next }
    })
  }

  function forgetTag(tagId) {
    all.value = all.value.map((t) =>
      t.tagIds.includes(tagId) ? { ...t, tagIds: t.tagIds.filter((x) => x !== tagId) } : t,
    )

    if (tagIds.value.includes(tagId)) {
      setTags(tagIds.value.filter((x) => x !== tagId))
    }
  }

  return {
    all, tracks, scopeTotal, loading, error, playlistId,
    search, tagIds, sort, dir,
    load, setScope, setSearch, setTags, setSort, resetFilters, isDefaultView, move,
    byId, upsert, removeLocal, applySync, update, remove, saveTags, applyBulkTags, forgetTag,
  }
})
