<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import PlaylistCover from '@/components/playlist/PlaylistCover.vue'
import PlaylistActions from '@/components/playlist/PlaylistActions.vue'
import TrackList from '@/components/track/TrackList.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import { formatDate, plural, TRACKS } from '@/shared/lib/format'
import { useLibraryStore } from '@/stores/library'
import { usePlayerStore } from '@/stores/player'
import { usePlaylistsStore } from '@/stores/playlists'
import { t } from '@/i18n'
import BaseLoader from '@/shared/ui/BaseLoader.vue'

const route = useRoute()
const router = useRouter()
const library = useLibraryStore()
const player = usePlayerStore()
const playlists = usePlaylistsStore()

const playlistId = computed(() => route.params.playlistId)
const playlist = computed(() => playlists.byId(playlistId.value))
const folder = computed(() => (playlist.value?.folderId ? playlists.folderById(playlist.value.folderId) : null))

watch(playlistId, (id) => {
  if (id) library.setScope(id)
}, { immediate: true })

function playAll() {
  const tracks = library.tracks
  if (tracks.length) player.playFrom(tracks[0].id, tracks, playlist.value?.name ?? '')
}

function playShuffled() {
  const tracks = library.tracks
  if (tracks.length === 0) return

  const first = tracks[Math.floor(Math.random() * tracks.length)]
  player.playFrom(first.id, tracks, playlist.value?.name ?? '')
  player.shuffle()
}

const actions = ref(null)

function openActions(event) {
  if (actions.value) {
    actions.value = null
    return
  }

  const rect = event.currentTarget.getBoundingClientRect()
  actions.value = { x: rect.right, y: rect.bottom + 6 }
}

function onDeleted() {
  if (folder.value) router.push({ name: 'folder', params: { folderId: folder.value.id } })
  else router.push({ name: 'playlists' })
}
</script>

<template>
  <div class="bar">
    <div class="crumb">
      <RouterLink :to="{ name: 'playlists' }">{{ t('playlist.title') }}</RouterLink>
      <template v-if="folder">
        <span>/</span>
        <RouterLink :to="{ name: 'folder', params: { folderId: folder.id } }">{{ folder.name }}</RouterLink>
</template>
      <span>/</span>
      <b>{{ playlist?.name ?? '…' }}</b>
    </div>
  </div>

  <BaseLoader v-if="!playlist && playlists.loading" />

  <p v-if="!playlist && !playlists.loading" class="msg">
    {{ t('playlist.notFound') }} <RouterLink :to="{ name: 'playlists' }">{{ t('playlist.back') }}</RouterLink>
  </p>

  <template v-else-if="playlist">
    <div class="head">
      <PlaylistCover
        class="cover"
        :kind="playlist.isDefault ? 'default' : 'playlist'"
        :cover-id="playlist.coverId"
      />

      <div class="about">
        <h1>{{ playlist.name }}</h1>
        <p>{{ t('playlist.meta', { tracks: plural(playlist.tracksCount, TRACKS), date: formatDate(playlist.createdAt) }) }}</p>

        <div class="buttons">
          <BaseButton variant="primary" :disabled="library.tracks.length === 0" @click="playAll">
            <Icon name="play" />
            {{ t('playlist.listen') }}
          </BaseButton>

          <BaseButton :disabled="library.tracks.length < 2" @click="playShuffled">
            <Icon name="shuffle" />
            {{ t('playlist.shuffle') }}
          </BaseButton>

          <BaseButton class="icon-btn" :title="t('common.actions')" @pointerdown.stop @click="openActions">
            <Icon name="ellipsis-vertical" />
          </BaseButton>
        </div>
      </div>
    </div>

    <TrackList :empty-text="t('playlist.empty')" />
</template>

  <PlaylistActions
    v-if="actions && playlist"
    :kind="playlist.isDefault ? 'default' : 'playlist'"
    :item="playlist"
    :x="actions.x"
    :y="actions.y"
    align="end"
    @deleted="onDeleted"
    @close="actions = null"
  />
</template>

<style scoped lang="scss">
.bar {
  display: flex;
  align-items: center;
  min-height: 34px;
  padding: 0 6px 14px;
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
    white-space: nowrap;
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

.head {
  display: flex;
  gap: 20px;
  padding: 2px 6px 20px;
}

.cover {
  width: 120px;
  flex: none;
}

.about {
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  min-width: 0;

  h1 {
    margin: 0 0 6px;
    font-size: 23px;
    font-weight: 500;
    line-height: 1.2;
    overflow-wrap: anywhere;
  }

  p {
    margin: 0 0 14px;
    font-size: 12.5px;
    color: var(--muted);
  }
}

.buttons {
  display: flex;
  gap: 8px;
}

.buttons .icon-btn {
  width: 34px;
  padding: 0;
}
</style>
