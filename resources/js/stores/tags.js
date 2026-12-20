import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import * as api from '@/shared/api/tags'
import { mergeById } from '@/shared/api/sync'
import { useLibraryStore } from '@/stores/library'
import { useSyncStore } from '@/stores/sync'

function byName(a, b) {
  return a.name.localeCompare(b.name, 'ru')
}

export const useTagsStore = defineStore('tags', () => {
  const sync = useSyncStore()

  const list = ref([])
  const loading = computed(() => sync.loading && !sync.loaded)
  const error = computed(() => (sync.loaded ? '' : sync.error))

  function load() {
    return sync.ensure()
  }

  function applySync(changed, deletedIds, full) {
    list.value = mergeById(list.value, changed, deletedIds, full).sort(byName)
  }

  function byId(id) {
    return list.value.find((t) => t.id === id)
  }

  async function create(name, color) {
    const tag = await api.createTag({ name, color })
    list.value = [...list.value, tag].sort(byName)
    sync.recount()
    return tag
  }

  async function update(id, name, color) {
    const fresh = await api.updateTag(id, { name, color })
    list.value = list.value.map((t) => (t.id === id ? fresh : t)).sort(byName)
    sync.recount()
  }

  async function remove(id) {
    await api.deleteTag(id)
    list.value = list.value.filter((t) => t.id !== id)
    useLibraryStore().forgetTag(id)
    sync.pullSoon()
  }

  return { list, loading, error, load, applySync, byId, create, update, remove }
})
