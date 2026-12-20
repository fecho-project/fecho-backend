import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { uploadTrack } from '@/shared/api/tracks'
import { useLibraryStore } from '@/stores/library'
import { useSyncStore } from '@/stores/sync'
import { t } from '@/i18n'

const MAX_SIZE = 200 * 1024 * 1024
const AUDIO_EXTENSIONS = /\.(mp3|m4a|flac|ogg|wav)$/i

export const useUploadsStore = defineStore('uploads', () => {
  const playlistIds = ref([])
  const author = ref('')
  const items = ref([])
  const running = ref(false)

  let nextKey = 1

  const waitingCount = computed(() => items.value.filter((i) => i.status === 'wait').length)

  function addFiles(files) {
    for (const file of files) {
      const item = {
        key: nextKey++,
        file,
        name: file.name,
        size: file.size,
        progress: 0,
        status: 'wait',
        error: '',
      }

      const isAudio = file.type.startsWith('audio/') || AUDIO_EXTENSIONS.test(file.name)

      if (!isAudio) {
        item.status = 'error'
        item.error = t('files.notAudio')
      } else if (file.size > MAX_SIZE) {
        item.status = 'error'
        item.error = t('files.tooBig')
      }

      items.value.push(item)
    }
  }

  function removeItem(key) {
    items.value = items.value.filter((i) => i.key !== key || i.status === 'loading')
  }

  function clear() {
    items.value = items.value.filter((i) => i.status === 'loading')
  }

  async function start() {
    if (running.value || playlistIds.value.length === 0) return

    running.value = true
    const targetPlaylistIds = [...playlistIds.value]
    const batchAuthor = author.value.trim() || t('common.unknownAuthor')
    const library = useLibraryStore()

    while (true) {
      const item = items.value.find((i) => i.status === 'wait')
      if (!item) break

      item.status = 'loading'
      item.progress = 0

      try {
        const track = await uploadTrack(item.file, targetPlaylistIds, (percent) => {
          item.progress = percent
        }, batchAuthor)

        item.status = 'done'
        item.progress = 100
        library.upsert(track)
      } catch (e) {
        item.status = 'error'
        item.error =
          e.response?.data?.errors?.audio?.[0] ??
          e.response?.data?.errors?.author?.[0] ??
          e.response?.data?.message ??
          t('files.failed')
      }
    }

    running.value = false

    useSyncStore().pullSoon()
  }

  return { playlistIds, author, items, running, waitingCount, addFiles, removeItem, clear, start }
})
