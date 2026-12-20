import { defineStore } from 'pinia'
import { ref, shallowRef, computed, watch } from 'vue'
import { trackStreamUrl, streamReady } from '@/shared/api/stream'
import { idbGet, idbSet, idbDelete } from '@/shared/lib/idb'
import { useLibraryStore } from '@/stores/library'
import { useEffectsStore } from '@/stores/effects'

const VOLUME_KEY = 'fecho.volume'
const QUEUE_KEY = 'player-queue'

function loadVolume() {
  const saved = localStorage.getItem(VOLUME_KEY)
  if (saved === null) return 0.7

  const value = Number(saved)
  if (!Number.isFinite(value)) return 0.7

  return Math.min(1, Math.max(0, value))
}

function shuffled(list) {
  const copy = [...list]

  for (let i = copy.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1))
    const temp = copy[i]
    copy[i] = copy[j]
    copy[j] = temp
  }

  return copy
}

export const usePlayerStore = defineStore('player', () => {
  const audio = new Audio()
  audio.preload = 'metadata'
  audio.crossOrigin = 'anonymous'

  const queue = shallowRef([])
  const index = ref(-1)
  const label = ref('')

  const playing = ref(false)
  const position = ref(0)
  const duration = ref(0)
  const volume = ref(loadVolume())
  const repeat = ref('off')

  const extras = new Map()

  function trackById(id) {
    return useLibraryStore().byId(id) ?? extras.get(id) ?? null
  }

  const currentId = computed(() => queue.value[index.value] ?? null)
  const current = computed(() => (currentId.value ? trackById(currentId.value) : null))

  audio.addEventListener('timeupdate', () => {
    position.value = audio.currentTime
  })

  audio.addEventListener('loadedmetadata', () => {
    duration.value = Number.isFinite(audio.duration) ? audio.duration : 0
  })

  audio.addEventListener('ended', () => {
    next(true)
  })

  let retriedIndex = null

  audio.addEventListener('error', () => {
    playing.value = false

    if (index.value < 0 || retriedIndex === index.value) return

    retriedIndex = index.value
    start()
  })

  watch(volume, (value) => {
    audio.volume = value
    localStorage.setItem(VOLUME_KEY, String(value))
  }, { immediate: true })

  function srcFor(track) {
    if (track.preview) return track.url
    return trackStreamUrl(track, { viaWorld: track.status === 'pending' })
  }

  let loadedIndex = null
  let loadSeq = 0
  let resumeAt = 0

  async function start(at = 0) {
    const i = index.value
    const track = current.value
    if (!track) return

    const seq = ++loadSeq
    position.value = at
    duration.value = 0
    loadedIndex = i

    await streamReady()
    if (seq !== loadSeq) return

    useEffectsStore().attach(audio)

    audio.src = srcFor(track)
    if (at) audio.currentTime = at
    audio.play()
      .then(() => { playing.value = true })
      .catch(() => { playing.value = false })
  }

  function playAt(i) {
    if (i < 0 || i >= queue.value.length) return

    if (i === index.value && loadedIndex === i) return toggle()

    index.value = i
    retriedIndex = null
    start()
  }

  function unload() {
    audio.pause()
    audio.removeAttribute('src')
    audio.load()
    loadedIndex = null
    playing.value = false
    position.value = 0
    duration.value = 0
  }

  function reset() {
    unload()
    queue.value = []
    index.value = -1
    label.value = ''
    extras.clear()
    retriedIndex = null
    idbDelete(QUEUE_KEY)
  }

  function toggle() {
    if (!current.value) return

    if (loadedIndex !== index.value) {
      start(resumeAt)
      resumeAt = 0
      return
    }

    if (playing.value) {
      audio.pause()
      playing.value = false
    } else {
      audio.play().catch(() => { playing.value = false })
      playing.value = true
    }
  }

  function seek(seconds) {
    if (!Number.isFinite(seconds)) return

    if (loadedIndex !== index.value) {
      resumeAt = seconds
      position.value = seconds
      return
    }

    audio.currentTime = seconds
    position.value = seconds
  }

  function playFrom(id, list, from = '') {
    const ids = list.map((t) => t.id)
    const i = ids.indexOf(id)
    if (i === -1) return

    if (currentId.value === id && sameQueue(ids)) return playAt(index.value)

    for (const t of list) if (t.preview) extras.set(t.id, t)

    queue.value = ids
    label.value = from
    loadedIndex = null
    playAt(i)
  }

  function sameQueue(ids) {
    const q = queue.value
    return q.length === ids.length && q[0] === ids[0] && q[q.length - 1] === ids[ids.length - 1]
  }

  function next(auto = false) {
    if (auto && repeat.value === 'one') {
      seek(0)
      audio.play().catch(() => { playing.value = false })
      return
    }

    if (index.value + 1 < queue.value.length) return playAt(index.value + 1)

    if (repeat.value !== 'off' && queue.value.length) return playAt(0)

    if (auto) playing.value = false
  }

  function prev() {
    if (position.value > 4) return seek(0)
    if (index.value > 0) return playAt(index.value - 1)
    if (repeat.value !== 'off' && queue.value.length) return playAt(queue.value.length - 1)
    seek(0)
  }

  function playNext(ids) {
    const at = index.value + 1
    queue.value = [...queue.value.slice(0, at), ...ids, ...queue.value.slice(at)]
    if (index.value < 0) playAt(0)
  }

  function addToQueue(ids) {
    const wasEmpty = queue.value.length === 0
    queue.value = [...queue.value, ...ids]
    if (wasEmpty) playAt(0)
  }

  function removeAt(i) {
    if (i === index.value) return
    queue.value = queue.value.filter((_, k) => k !== i)
    if (i < index.value) {
      index.value -= 1
      if (loadedIndex !== null) loadedIndex = index.value
    }
  }

  function move(from, to) {
    if (from === to) return

    const list = [...queue.value]
    const [id] = list.splice(from, 1)
    list.splice(to, 0, id)

    let i = index.value
    if (from === i) i = to
    else if (from < i && to >= i) i -= 1
    else if (from > i && to <= i) i += 1

    queue.value = list
    index.value = i
    if (loadedIndex !== null) loadedIndex = i
  }

  function shuffle() {
    if (index.value < 0) {
      queue.value = shuffled(queue.value)
      return
    }

    const id = queue.value[index.value]
    const rest = queue.value.filter((_, k) => k !== index.value)
    queue.value = [id, ...shuffled(rest)]
    index.value = 0
    if (loadedIndex !== null) loadedIndex = 0
  }

  function clear() {
    if (index.value < 0) {
      queue.value = []
      return
    }

    queue.value = [queue.value[index.value]]
    index.value = 0
    if (loadedIndex !== null) loadedIndex = 0
  }

  function cycleRepeat() {
    if (repeat.value === 'off') repeat.value = 'all'
    else if (repeat.value === 'all') repeat.value = 'one'
    else repeat.value = 'off'
  }

  function dropTracks(ids) {
    const gone = new Set(ids)
    const playingGone = currentId.value && gone.has(currentId.value)

    const before = queue.value.slice(0, Math.max(0, index.value)).filter((id) => gone.has(id)).length
    queue.value = queue.value.filter((id) => !gone.has(id))

    if (playingGone) {
      unload()
      index.value = -1
    } else if (index.value >= 0) {
      index.value -= before
      if (loadedIndex !== null) loadedIndex = index.value
    }
  }

  function getAudioElement() {
    return audio
  }

  let saveTimer = null

  function save() {
    clearTimeout(saveTimer)
    saveTimer = setTimeout(() => {
      const kept = queue.value.map((id, k) => ({ id, k })).filter(({ id }) => !extras.has(id))
      const keptIndex = kept.findIndex(({ k }) => k === index.value)

      idbSet(QUEUE_KEY, {
        queue: kept.map(({ id }) => id),
        index: keptIndex,
        label: label.value,
        position: keptIndex >= 0 ? Math.floor(position.value) : 0,
        repeat: repeat.value,
      })
    }, 500)
  }

  watch([queue, index, repeat], save)
  let lastSavedPosition = 0
  watch(position, (value) => {
    if (Math.abs(value - lastSavedPosition) >= 5) {
      lastSavedPosition = value
      save()
    }
  })

  async function restore() {
    if (index.value >= 0) return

    const saved = await idbGet(QUEUE_KEY)
    if (!saved?.queue) return

    const library = useLibraryStore()
    const exists = (id) => Boolean(library.byId(id))

    const savedIndex = saved.index ?? -1
    const lostBefore = saved.queue.slice(0, Math.max(0, savedIndex)).filter((id) => !exists(id)).length
    const currentLost = savedIndex >= 0 && !exists(saved.queue[savedIndex])

    queue.value = saved.queue.filter(exists)
    label.value = saved.label ?? ''
    repeat.value = saved.repeat ?? 'off'

    if (savedIndex >= 0 && !currentLost) {
      index.value = savedIndex - lostBefore
      position.value = saved.position ?? 0
      resumeAt = saved.position ?? 0
      duration.value = current.value?.duration ?? 0
    }
  }

  return {
    queue, index, label,
    playing, position, duration, volume, repeat,
    current, currentId,
    trackById, playFrom, playAt, toggle, next, prev, seek, reset,
    playNext, addToQueue, removeAt, move, shuffle, clear,
    cycleRepeat, dropTracks, getAudioElement, restore,
  }
})
