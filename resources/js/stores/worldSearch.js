import { defineStore } from 'pinia'
import { ref, watch } from 'vue'
import { fetchSources, searchWorld } from '@/shared/api/world'
import { importTrack } from '@/shared/api/tracks'
import { useLibraryStore } from '@/stores/library'
import { useRealtimeStore } from '@/stores/realtime'
import { useNotifyStore } from '@/stores/notify'
import { t } from '@/i18n'

const SOURCE_KEY = 'fecho.world-source'

export const useWorldSearchStore = defineStore('worldSearch', () => {
  const sources = ref([])
  const sourcesLoaded = ref(false)
  const sourcesError = ref('')
  const source = ref(localStorage.getItem(SOURCE_KEY) || null)

  const query = ref('')
  const items = ref([])
  const searched = ref(false)
  const loading = ref(false)
  const error = ref('')

  watch(source, (value) => {
    if (value) localStorage.setItem(SOURCE_KEY, value)
  })

  let requestId = 0

  async function loadSources() {
    sourcesError.value = ''
    try {
      sources.value = await fetchSources()
      sourcesLoaded.value = true

      if (!sources.value.some((s) => s.id === source.value)) {
        source.value = sources.value[0]?.id ?? null
      }
    } catch (e) {
      sourcesError.value = e.response?.data?.message ?? t('search.sourcesFailed')
    }
  }

  async function search() {
    const text = query.value.trim()
    if (!text || !source.value) return

    const myId = ++requestId
    loading.value = true
    error.value = ''

    try {
      const found = await searchWorld(source.value, text)
      if (myId !== requestId) return

      items.value = found
      searched.value = true
    } catch (e) {
      if (myId !== requestId) return
      error.value = e.response?.data?.message ?? t('search.failed')
    } finally {
      if (myId === requestId) loading.value = false
    }
  }

  async function add(item, playlistIds) {
    const library = useLibraryStore()
    const realtime = useRealtimeStore()
    const notify = useNotifyStore()

    const rows = await importTrack(item.source, item.sourceId, playlistIds)

    rows.forEach((row) => library.upsert(row))
    item.inLibrary = true

    if (rows.some((row) => row.status === 'pending')) {
      realtime.expectImport(item.source, item.sourceId, item.name)
      notify.info(t('search.adding', { name: item.name }))
    } else {
      notify.success(t('search.added', { name: item.name }))
    }
  }

  return {
    sources, sourcesLoaded, sourcesError, source,
    query, items, searched, loading, error,
    loadSources, search, add,
  }
})
