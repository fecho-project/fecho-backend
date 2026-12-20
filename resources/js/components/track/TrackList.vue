<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useVirtualList } from '@/shared/lib/virtualList'
import { useRowDrag } from '@/shared/lib/rowDrag'
import TrackRow from '@/components/track/TrackRow.vue'
import TrackEditModal from '@/components/track/TrackEditModal.vue'
import TrackInfoModal from '@/components/track/TrackInfoModal.vue'
import TrackTagsModal from '@/components/tag/TrackTagsModal.vue'
import TagPill from '@/shared/ui/TagPill.vue'
import BaseMenu from '@/shared/ui/BaseMenu.vue'
import MenuItem from '@/shared/ui/MenuItem.vue'
import MenuDivider from '@/shared/ui/MenuDivider.vue'
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue'
import PlaylistPickerModal from '@/components/playlist/PlaylistPickerModal.vue'
import BulkTagsModal from '@/components/tag/BulkTagsModal.vue'
import { copyTracks, downloadTrack } from '@/shared/api/tracks'
import { useNotifyStore } from '@/stores/notify'
import { useSyncStore } from '@/stores/sync'
import Icon from '@/shared/ui/Icon.vue'
import { useLibraryStore } from '@/stores/library'
import { usePlayerStore } from '@/stores/player'
import { usePlaylistsStore } from '@/stores/playlists'
import { useTagsStore } from '@/stores/tags'
import { plural, TRACKS } from '@/shared/lib/format'
import { isMobile, isTouch } from '@/shared/lib/media'
import { t, intl } from '@/i18n'
import BaseLoader from '@/shared/ui/BaseLoader.vue'

defineProps({
  emptyText: { type: String, default: '' },
})

const library = useLibraryStore()
const player = usePlayerStore()
const playlists = usePlaylistsStore()
const tags = useTagsStore()
const notify = useNotifyStore()
const sync = useSyncStore()

const menu = ref(null)
const editing = ref(null)
const informing = ref(null)
const tagging = ref(null)
const removing = ref(null)
const copying = ref(null)
const bulkTagging = ref(null)
const removeBusy = ref(false)
const removeError = ref('')

const contextLabel = computed(() => (library.playlistId
  ? playlists.byId(library.playlistId)?.name ?? t('list.playlist')
  : t('list.music')))

function play(id) {
  player.playFrom(id, library.tracks, contextLabel.value)
}

const ROW_HEIGHT = 60

const listEl = ref(null)
const { range } = useVirtualList(listEl, () => library.tracks.length, ROW_HEIGHT)
const visible = computed(() => library.tracks.slice(range.value.start, range.value.end))

const canReorder = computed(() =>
  Boolean(library.playlistId) && library.sort === 'position' && library.isDefaultView && !selecting.value,
)

const { drag, bind: bindDrag, isSuppressed } = useRowDrag({
  listEl,
  items: () => library.tracks,
  rowHeight: ROW_HEIGHT,
  enabled: () => canReorder.value,
  onDrop: (id, afterId) => library.move(id, afterId).catch(() => notify.error(t('list.moveFailed'))),
})

watch(listEl, bindDrag)

const dragged = computed(() => (drag.value ? library.byId(drag.value.id) : null))

function playlistName(track) {
  return playlists.byId(track.playlistId)?.name ?? '…'
}

const selecting = ref(false)
const selected = ref(new Set())
let anchorId = null

const selectedCount = computed(() => selected.value.size)

function selectedIds() {
  return library.tracks.filter((t) => selected.value.has(t.id)).map((t) => t.id)
}

function onSelect(track, event) {
  if (isSuppressed()) return
  const multi = event.ctrlKey || event.metaKey
  if (!multi && !event.shiftKey && !selecting.value) {
    if (isMobile.value || isTouch.value) play(track.id)
    return
  }

  selecting.value = true

  const next = new Set(selected.value)

  if (event.shiftKey && anchorId) {
    const ids = library.tracks.map((t) => t.id)
    const a = ids.indexOf(anchorId)
    const b = ids.indexOf(track.id)
    if (a !== -1 && b !== -1) {
      for (let i = Math.min(a, b); i <= Math.max(a, b); i++) next.add(ids[i])
    }
  } else if (next.has(track.id)) {
    next.delete(track.id)
  } else {
    next.add(track.id)
  }

  anchorId = track.id
  selected.value = next
  window.getSelection()?.removeAllRanges()
}

function clearSelection() {
  selected.value = new Set()
  anchorId = null
  selecting.value = false
}

function selectFromMenu() {
  const track = menu.value.track
  closeMenu()
  selecting.value = true
  selected.value = new Set([...selected.value, track.id])
  anchorId = track.id
}

watch(() => library.playlistId, clearSelection)

function onKey(event) {
  if (event.key === 'Escape' && selecting.value && !removing.value && !copying.value && !bulkTagging.value) clearSelection()
}

onMounted(() => window.addEventListener('keydown', onKey))
onUnmounted(() => window.removeEventListener('keydown', onKey))

function bulkPlayNext() {
  player.playNext(selectedIds())
  notify.success(t('list.playNextDone', { tracks: plural(selectedCount.value, TRACKS) }))
  clearSelection()
}

function bulkAddToQueue() {
  player.addToQueue(selectedIds())
  notify.success(t('list.queuedDone', { tracks: plural(selectedCount.value, TRACKS) }))
  clearSelection()
}

function bulkCopy() {
  copying.value = selectedIds()
}

async function saveCopy(playlistIds) {
  const added = await copyTracks(copying.value, playlistIds)
  notify.success(added ? t('list.added', { tracks: plural(added, TRACKS) }) : t('list.alreadyThere'))
  sync.pullSoon()
  clearSelection()
}

function bulkTags() {
  bulkTagging.value = selectedIds()
}

function bulkRemove() {
  const ids = selectedIds()
  removing.value = {
    ids,
    title: t('list.deleteMany', { tracks: plural(ids.length, TRACKS) }),
    text: t('list.deleteManyText'),
  }
  removeError.value = ''
}

const menuTags = computed(() => {
  if (!menu.value) return []
  return menu.value.track.tagIds.map((id) => tags.byId(id)).filter(Boolean)
})

function openMenu(event, track) {
  if (isSuppressed()) return
  menu.value = { x: event.clientX, y: event.clientY, track }
}

function closeMenu() {
  menu.value = null
}

function playFromMenu() {
  play(menu.value.track.id)
  closeMenu()
}

function startEdit() {
  editing.value = menu.value.track
  closeMenu()
}

function startInfo() {
  informing.value = menu.value.track
  closeMenu()
}

function startTags() {
  tagging.value = menu.value.track
  closeMenu()
}

function startRemove() {
  const track = menu.value.track
  removing.value = {
    ids: [track.id],
    title: t('list.deleteOne'),
    text: t('list.deleteOneText', { name: track.name, playlist: playlistName(track) }),
  }
  removeError.value = ''
  closeMenu()
}

function playNextFromMenu() {
  player.playNext([menu.value.track.id])
  closeMenu()
}

function addToQueueFromMenu() {
  player.addToQueue([menu.value.track.id])
  closeMenu()
}

async function downloadFromMenu() {
  const track = menu.value.track
  closeMenu()
  notify.info(t('list.downloading', { name: track.name }))

  try {
    await downloadTrack(track)
  } catch (e) {
    notify.error(t('list.downloadFailed', { name: track.name }))
  }
}

function cancelRemove() {
  if (removeBusy.value) return
  removing.value = null
}

async function confirmRemove() {
  removeBusy.value = true
  removeError.value = ''

  try {
    const ids = removing.value.ids
    await library.remove(ids)
    player.dropTracks(ids)
    removing.value = null
    clearSelection()
  } catch (e) {
    removeError.value = t('common.deleteFailed')
  } finally {
    removeBusy.value = false
  }
}
</script>

<template>
  <BaseLoader v-if="library.loading && library.tracks.length === 0" />

  <p v-else-if="library.error" class="msg error">
    {{ library.error }}
    <button @click="library.load()">{{ t('common.retry') }}</button>
  </p>

  <p v-else-if="library.tracks.length === 0" class="msg">
    <template v-if="library.search || library.tagIds.length">{{ t('common.nothingFound') }}
</template>
    <template v-else>
{{ emptyText || t('list.empty') }}
</template>
  </p>

  <div v-if="selecting" class="selection">
    <b>{{ t('list.selected', { n: selectedCount.toLocaleString(intl()) }) }}</b>

    <template v-if="selectedCount">
      <button :title="t('list.playNext')" @click="bulkPlayNext"><Icon name="list-start" :size="15" stroke-width="1.8" /></button>
      <button :title="t('list.addToQueue')" @click="bulkAddToQueue"><Icon name="list-plus" :size="15" stroke-width="1.8" /></button>
      <button :title="t('list.addToPlaylists')" @click="bulkCopy"><Icon name="folder-plus" :size="15" stroke-width="1.8" /></button>
      <button :title="t('common.tagsDots')" @click="bulkTags"><Icon name="tags" :size="15" stroke-width="1.8" /></button>
      <button :title="t('common.deleteDots')" class="danger" @click="bulkRemove"><Icon name="trash-2" :size="15" stroke-width="1.8" /></button>
</template>
    <button :title="t('list.clearSelection')" @click="clearSelection"><Icon name="x" :size="15" stroke-width="1.8" /></button>
  </div>

  <p v-if="library.tracks.length" class="count">
    <template v-if="library.search || library.tagIds.length">
      {{ t('list.found', { n: library.tracks.length.toLocaleString(intl()), tracks: plural(library.scopeTotal, TRACKS) }) }}
</template>
    <template v-else>
{{ plural(library.tracks.length, TRACKS) }}
</template>
  </p>

  <div
    v-if="library.tracks.length"
    ref="listEl"
    class="vlist"
    :class="{ reorder: canReorder, dragging: drag }"
    :style="{ height: `${library.tracks.length * ROW_HEIGHT}px` }"
  >
    <div class="window" :style="{ transform: `translateY(${range.start * ROW_HEIGHT}px)` }">
      <TrackRow
        v-for="track in visible"
        :key="track.id"
        :data-id="track.id"
        :class="{ 'drag-source': drag?.id === track.id }"
        :track="track"
        :current="player.currentId === track.id"
        :playing="player.playing"
        :selected="selected.has(track.id)"
        :selecting="selecting"
        @play="play"
        @select="(event) => onSelect(track, event)"
        @menu="(event) => openMenu(event, track)"
      />
    </div>

    <!-- перетаскивание: куда встанет и сама строка под пальцем -->
    <div v-if="drag && drag.lineY !== null" class="drop-line" :style="{ top: `${drag.lineY - 1}px` }" />
    <div v-if="dragged" class="drag-ghost" :style="{ transform: `translateY(${drag.ghostY}px)` }">
      <TrackRow
        :track="dragged"
        :current="player.currentId === dragged.id"
        :playing="player.playing"
      />
    </div>
  </div>

  <BaseMenu v-if="menu" :x="menu.x" :y="menu.y" @close="closeMenu">
    <div class="head">
      <b>{{ menu.track.name }}</b>
      <i>{{ menu.track.author }}</i>
    </div>

    <MenuDivider />

    <MenuItem @click="playFromMenu">
      <template #icon>
<Icon name="play" />
</template>
      {{ t('list.play') }}
    </MenuItem>

    <MenuItem @click="playNextFromMenu">
      <template #icon>
<Icon name="list-start" />
</template>
      {{ t('list.playNextOne') }}
    </MenuItem>

    <MenuItem @click="addToQueueFromMenu">
      <template #icon>
<Icon name="list-plus" />
</template>
      {{ t('list.addToQueue') }}
    </MenuItem>

    <MenuItem @click="selectFromMenu">
      <template #icon>
<Icon name="square-check" />
</template>
      {{ t('list.select') }}
    </MenuItem>

    <MenuDivider />

    <MenuItem @click="startTags">
      <template #icon>
<Icon name="tag" />
</template>
      {{ t('common.tagsDots') }}
    </MenuItem>

    <div v-if="menuTags.length" class="menu-tags">
      <TagPill v-for="tag in menuTags" :key="tag.id" :name="tag.name" :color="tag.color" />
    </div>

    <MenuItem @click="startInfo">
      <template #icon>
<Icon name="info" />
</template>
      {{ t('common.infoDots') }}
    </MenuItem>

    <MenuItem @click="startEdit">
      <template #icon>
<Icon name="pencil" />
</template>
      {{ t('common.editDots') }}
    </MenuItem>

    <MenuItem v-if="menu.track.status !== 'pending'" @click="downloadFromMenu">
      <template #icon>
<Icon name="download" />
</template>
      {{ t('list.download') }}
    </MenuItem>

    <MenuDivider />

    <MenuItem danger @click="startRemove">
      <template #icon>
<Icon name="trash-2" />
</template>
      {{ t('common.delete') }}
    </MenuItem>
  </BaseMenu>

  <TrackInfoModal
    v-if="informing"
    :track="informing"
    @close="informing = null"
  />

  <TrackEditModal
    v-if="editing"
    :track="editing"
    @close="editing = null"
  />

  <TrackTagsModal
    v-if="tagging"
    :track="tagging"
    @close="tagging = null"
  />

  <PlaylistPickerModal
    v-if="copying"
    :subject="plural(copying.length, TRACKS)"
    :initial="[]"
    :save="saveCopy"
    @close="copying = null"
  />

  <BulkTagsModal
    v-if="bulkTagging"
    :ids="bulkTagging"
    @saved="clearSelection"
    @close="bulkTagging = null"
  />

  <ConfirmDialog
    v-if="removing"
    :title="removing.title"
    :text="removing.text"
    :confirm-text="t('common.delete')"
    danger
    :busy="removeBusy"
    :error="removeError"
    @confirm="confirmRemove"
    @cancel="cancelRemove"
  />
</template>

<style scoped lang="scss">
.selection {
  position: sticky;
  top: -14px;
  z-index: 5;
  display: flex;
  align-items: center;
  gap: 4px;
  margin: -14px -16px 8px;
  padding: 10px 16px;
  background: var(--bg);
  border-bottom: 1px solid var(--line);

  b {
    margin-right: auto;
    font-weight: 500;
    font-size: 12.5px;
    color: var(--accent-text);
  }

  button {
    width: 32px;
    height: 32px;
    display: grid;
    place-items: center;
    border-radius: 8px;
    color: var(--dim);

    svg { margin: 0; }

    &:hover {
      background: var(--control);
      color: var(--text);
    }

    &.danger:hover { color: var(--warn); }
  }
}

.count {
  margin: 0 0 8px;
  padding: 0 8px;
  font-size: 11.5px;
  color: var(--muted);
}

.vlist {
  position: relative;
}

.vlist.reorder {
  user-select: none;
  -webkit-user-select: none;
  -webkit-touch-callout: none;
}

.vlist.dragging { cursor: grabbing; }

.vlist :deep(.drag-source) { opacity: .3; }

.drop-line {
  position: absolute;
  left: 8px;
  right: 8px;
  z-index: 3;
  height: 2px;
  border-radius: 1px;
  background: var(--accent);
  pointer-events: none;
}

.drag-ghost {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  z-index: 4;
  pointer-events: none;

  :deep(.row) {
    background: var(--surface);
    border-color: var(--accent-line);
    box-shadow: 0 10px 30px var(--shadow);
    transform: scale(1.02);
  }
}

.window {
  position: absolute;
  left: 0;
  right: 0;
  top: 0;
  will-change: transform;
}

.msg {
  padding: 22px 8px;
  color: var(--muted);
  font-size: 12.5px;
}

.error { color: var(--warn); }

.menu-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  max-width: 260px;
  padding: 4px 10px 8px 34px;
}

.head {
  padding: 8px 10px 4px;
  min-width: 0;

  b {
    display: block;
    font-weight: 400;
    font-size: 12.5px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  i {
    display: block;
    margin-top: 3px;
    font-style: normal;
    font-size: 11.5px;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}
</style>
