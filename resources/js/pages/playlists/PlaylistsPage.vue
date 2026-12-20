<script setup>
import { ref, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import PlaylistTile from '@/components/playlist/PlaylistTile.vue'
import PlaylistActions from '@/components/playlist/PlaylistActions.vue'
import { usePlaylistsStore } from '@/stores/playlists'
import { t } from '@/i18n'
import BaseLoader from '@/shared/ui/BaseLoader.vue'

const playlists = usePlaylistsStore()
const route = useRoute()
const router = useRouter()

playlists.load()

const folderId = computed(() => route.params.folderId ?? null)
const folder = computed(() => (folderId.value ? playlists.folderById(folderId.value) : null))

const tiles = computed(() => {
  const others = playlists.list.filter((p) => !p.isDefault)

  if (folderId.value) {
    return others
      .filter((p) => p.folderId === folderId.value)
      .map((p) => ({ kind: 'playlist', item: p }))
  }

  const result = []

  if (playlists.defaultPlaylist) {
    result.push({ kind: 'default', item: playlists.defaultPlaylist })
  }

  if (playlists.mode === 'folders') {
    result.push(...playlists.folders.map((f) => ({ kind: 'folder', item: f })))
    result.push(...others.filter((p) => !p.folderId).map((p) => ({ kind: 'playlist', item: p })))
  } else {
    result.push(...others.map((p) => ({ kind: 'playlist', item: p })))
  }

  return result
})

function open(tile) {
  if (tile.kind === 'folder') {
    router.push({ name: 'folder', params: { folderId: tile.item.id } })
  } else {
    router.push({ name: 'playlist', params: { playlistId: tile.item.id } })
  }
}

const actions = ref(null)

function openActions(event, tile) {
  actions.value = { kind: tile.kind, item: tile.item, x: event.clientX, y: event.clientY }
}

</script>

<template>
  <div class="bar">
    <div class="crumb">
      <template v-if="folderId">
        <RouterLink :to="{ name: 'playlists' }">{{ t('playlist.title') }}</RouterLink>
        <span>/</span>
        <b>{{ folder?.name ?? '…' }}</b>
</template>
      <b v-else>{{ t('playlist.title') }}</b>
    </div>

  </div>

  <BaseLoader v-if="playlists.loading && playlists.list.length === 0" />

  <p v-else-if="playlists.error" class="msg error">
    {{ playlists.error }}
    <button @click="playlists.load()">{{ t('common.retry') }}</button>
  </p>

  <p v-else-if="folderId && !folder" class="msg">
    {{ t('playlist.folderNotFound') }} <RouterLink :to="{ name: 'playlists' }">{{ t('playlist.back') }}</RouterLink>
  </p>

  <p v-else-if="tiles.length === 0" class="msg">
    {{ folderId ? t('playlist.folderEmpty') : t('playlist.none') }}
  </p>

  <div v-else :class="playlists.view === 'list' ? 'list' : 'grid'">
    <PlaylistTile
      v-for="tile in tiles"
      :key="tile.kind + tile.item.id"
      :kind="tile.kind"
      :item="tile.item"
      :compact="playlists.view === 'list'"
      @open="open(tile)"
      @menu="(event) => openActions(event, tile)"
    />
  </div>

  <PlaylistActions
    v-if="actions"
    :kind="actions.kind"
    :item="actions.item"
    :x="actions.x"
    :y="actions.y"
    @close="actions = null"
  />

</template>

<style scoped lang="scss">
.bar {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 34px;
  padding: 0 6px 16px;
}

.crumb {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  font-size: 15px;

  a {
    color: var(--muted);
    text-decoration: none;
    transition: color .12s;

    &:hover { color: var(--text); }
  }

  span { color: var(--faint); }

  b {
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}

.msg {
  padding: 22px 8px;
  color: var(--muted);
  font-size: 12.5px;

  a { color: var(--accent); }
}

.error { color: var(--warn); }

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(142px, 1fr));
  gap: 18px;
  padding: 4px 6px;
}
.list {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 4px 0;
}
</style>
