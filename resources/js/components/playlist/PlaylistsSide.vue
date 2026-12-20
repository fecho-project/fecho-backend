<script setup>
import { ref, computed, watch } from 'vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import NameModal from '@/components/playlist/NameModal.vue'
import { useRoute, useRouter } from 'vue-router'
import Icon from '@/shared/ui/Icon.vue'
import { plural, PLAYLISTS, FOLDERS } from '@/shared/lib/format'
import { usePlaylistsStore } from '@/stores/playlists'
import { t } from '@/i18n'

const playlists = usePlaylistsStore()
const route = useRoute()
const router = useRouter()

function setMode(mode) {
  playlists.mode = mode

  if (mode === 'flat' && route.name === 'folder') {
    router.push({ name: 'playlists' })
  }
}
const folderId = computed(() => route.params.folderId ?? null)
const folder = computed(() => folderId.value ? playlists.folderById(folderId.value) : null)

const creating = ref(null)

const createHint = computed(() => {
  if (creating.value === 'folder') return t('playlistsSide.hintFolder')
  return folder.value
    ? t('playlistsSide.hintInFolder', { name: folder.value.name })
    : t('playlistsSide.hintTop')
})

function saveNew(name) {
  return creating.value === 'folder'
    ? playlists.createFolder(name)
    : playlists.createPlaylist(name, folderId.value)
}

watch(() => route.fullPath, () => { creating.value = null })
</script>

<template>
  <p class="label">{{ t('playlistsSide.creating') }}</p>
    <div class="creation">
      <BaseButton v-if="!folderId && playlists.mode === 'folders'" @click="creating = 'folder'">
        <Icon name="folder-plus" />
          {{ t('playlistsSide.folder') }}
      </BaseButton>
      <BaseButton :disabled="Boolean(folderId && !folder)" @click="creating = 'playlist'">
        <Icon name="list-plus" />
          {{ t('playlistsSide.playlist') }}
      </BaseButton>
    </div>
  <hr class="sep">
  <p class="label">{{ t('playlistsSide.view') }}</p>
  <div class="seg" role="group" :aria-label="t('playlistsSide.viewAria')">
    <button :class="{ on: playlists.view === 'grid' }" :aria-pressed="playlists.view === 'grid'" @click="playlists.view = 'grid'"><Icon name="layout-grid" /> {{ t('playlistsSide.grid') }}</button>
    <button :class="{ on: playlists.view === 'list' }" :aria-pressed="playlists.view === 'list'" @click="playlists.view = 'list'"><Icon name="list" /> {{ t('playlistsSide.list') }}</button>
  </div>
  <hr class="sep">
  <p class="label">{{ t('playlistsSide.display') }}</p>

  <div class="seg">
    <button :class="{ on: playlists.mode === 'folders' }" @click="setMode('folders')">
      <Icon name="folder" />
      {{ t('playlistsSide.withFolders') }}
    </button>
    <button :class="{ on: playlists.mode === 'flat' }" @click="setMode('flat')">
      <Icon name="list-music" />
      {{ t('playlistsSide.flat') }}
    </button>
  </div>

  <p class="note">
    {{ playlists.mode === 'folders' ? t('playlistsSide.withFoldersNote') : t('playlistsSide.flatNote') }}
  </p>

  <hr class="sep">

  <p class="info">
    {{ t('playlistsSide.inLibrary') }}
    <b>{{ plural(playlists.folders.length, FOLDERS) }} · {{ plural(playlists.list.length, PLAYLISTS) }}</b>
  </p>
  <NameModal
    v-if="creating"
    :title="creating === 'folder' ? t('playlistsSide.newFolder') : t('playlistsSide.newPlaylist')"
    :placeholder="creating === 'folder' ? t('playlistsSide.folderPlaceholder') : t('playlistsSide.playlistPlaceholder')"
    :hint="createHint"
    :submit-text="t('common.create')"
    :save="saveNew"
    @close="creating = null"
  />
</template>

<style scoped lang="scss">
.creation {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
  .btn { flex: 1; }
}

.label {
  margin: 0 0 9px;
  font-size: 11.5px;
  color: var(--muted);
}

.seg {
  display: flex;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  overflow: hidden;

  button {
    flex: 1;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    font-size: 12.5px;
    color: var(--muted);
    transition: background-color .12s, color .12s;

    svg {
      width: 13px;
      height: 13px;
      margin: 0;
      stroke-width: 1.8;
    }

    &:hover {
      background: var(--control);
      color: var(--text);
    }

    &.on {
      background: var(--raise-2);
      color: var(--text);
    }
  }
}

.note {
  margin: 10px 0 0;
  font-size: 11.5px;
  line-height: 1.55;
  color: var(--faint);
}

.sep {
  border: 0;
  border-top: 1px solid var(--line-soft);
  margin: 20px 0 12px;
}

.info {
  margin: 0;
  font-size: 12.5px;
  color: var(--muted);

  b {
    display: block;
    margin-top: 3px;
    font-weight: 400;
    color: var(--dim);
  }
}
</style>
