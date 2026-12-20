import { defineStore } from 'pinia'
import { ref, watch } from 'vue'
import { createEcho } from '@/shared/realtime/echo'
import { useLibraryStore } from '@/stores/library'
import { useSyncStore } from '@/stores/sync'
import { useNotifyStore } from '@/stores/notify'
import { useAuthStore } from '@/stores/auth'
import { t } from '@/i18n'
import { REVERB_KEY } from '@/shared/lib/config'

export const useRealtimeStore = defineStore('realtime', () => {
  const connected = ref(false)

  let echo = null
  let channelName = null
  let wasConnected = false

  const myImports = new Map()

  const library = useLibraryStore()
  const sync = useSyncStore()
  const notify = useNotifyStore()

  function connect(userId) {
    if (echo || !userId || !REVERB_KEY) return

    echo = createEcho()
    channelName = `user.${userId}`

    echo.connector.pusher.connection.bind('state_change', ({ current }) => {
      connected.value = current === 'connected'

      if (current === 'connected' && wasConnected) sync.pullSoon(0)
      if (current === 'connected') wasConnected = true
    })

    echo.private(channelName)
      .listen('.library.changed', () => sync.pullSoon())
      .listen('.track.import_failed', onImportFailed)
      .listen('.profile.changed', () => useAuthStore().fetchProfile().catch(() => {}))
  }

  function disconnect() {
    if (!echo) return
    echo.leave(channelName)
    echo.disconnect()
    echo = null
    wasConnected = false
    connected.value = false
  }

  function expectImport(source, sourceId, name) {
    myImports.set(`${source}:${sourceId}`, name)
  }

  watch(() => library.all, (rows) => {
    if (myImports.size === 0) return

    for (const row of rows) {
      const key = `${row.sourceType}:${row.sourceId}`
      if (row.status === 'ready' && myImports.has(key)) {
        notify.success(t('search.added', { name: myImports.get(key) }))
        myImports.delete(key)
      }
    }
  })

  function onImportFailed({ name, source_type: source, source_id: sourceId }) {
    myImports.delete(`${source}:${sourceId}`)
    notify.error(t('search.addFailed', { name }))
  }

  return { connected, connect, disconnect, expectImport }
})
