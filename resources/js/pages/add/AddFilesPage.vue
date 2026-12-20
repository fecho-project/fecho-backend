<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import PlaylistPickerModal from '@/components/playlist/PlaylistPickerModal.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import { formatSize } from '@/shared/lib/format'
import { usePlaylistsStore } from '@/stores/playlists'
import { useUploadsStore } from '@/stores/uploads'
import { t } from '@/i18n'
import BaseLoader from '@/shared/ui/BaseLoader.vue'

const playlists = usePlaylistsStore()
const uploads = useUploadsStore()

playlists.load()

const picker = ref(null)
const over = ref(false)

watch(() => playlists.defaultPlaylist?.id, (id) => {
  if (id && uploads.playlistIds.length === 0) uploads.playlistIds = [id]
}, { immediate: true })

const choosing = ref(false)

const targetText = computed(() => {
  const names = uploads.playlistIds.map((id) => playlists.byId(id)?.name).filter(Boolean)
  if (names.length === 0) return t('files.pickPlaylists')
  return names.length === 1 ? names[0] : `${names[0]} ${t('common.andMore', { n: names.length - 1 })}`
})

function openPicker() {
  picker.value.click()
}

function onPick(event) {
  uploads.addFiles(event.target.files)
  event.target.value = ''
}

function onDrop(event) {
  over.value = false
  uploads.addFiles(event.dataTransfer.files)
}

function statusText(item) {
  if (item.status === 'wait') return t('files.wait')
  if (item.status === 'loading') return `${item.progress}%`
  if (item.status === 'done') return t('files.done')
  return item.error
}

function blockDrop(event) {
  event.preventDefault()
}

onMounted(() => {
  window.addEventListener('dragover', blockDrop)
  window.addEventListener('drop', blockDrop)
})

onUnmounted(() => {
  window.removeEventListener('dragover', blockDrop)
  window.removeEventListener('drop', blockDrop)
})
</script>

<template>
  <BaseLoader v-if="playlists.loading && playlists.list.length === 0" />

  <p v-else-if="playlists.error" class="msg error">
    {{ playlists.error }}
    <button @click="playlists.load()">{{ t('common.retry') }}</button>
  </p>

  <div v-else class="center wide">
    <p class="title">{{ t('files.where') }}</p>
    <p class="note">{{ t('files.whereNote') }}</p>

    <div class="first-pick">
      <button class="target" :disabled="uploads.running" @click="choosing = true">
        <Icon name="list-music" :size="15" stroke-width="1.8" />
        <span>{{ targetText }}</span>
        <Icon name="chevron-down" :size="15" stroke-width="1.8" />
      </button>
    </div>

    <label class="author-field">
      <span>{{ t('common.author') }}</span>
      <input v-model="uploads.author" type="text" :placeholder="t('common.unknownAuthor')" maxlength="100" :disabled="uploads.running">
    </label>

    <template v-if="uploads.playlistIds.length">

    <div
      class="drop"
      :class="{ over }"
      @click="openPicker"
      @dragover.prevent="over = true"
      @dragleave="over = false"
      @drop.prevent="onDrop"
    >
      <Icon name="upload" :size="26" stroke-width="1.5" />
      <b>{{ t('files.dropTitle') }}</b>
      <span>{{ t('files.dropOr') }}</span>
      <span>{{ t('files.formats') }}</span>
      <span>{{ t('files.multiple') }}</span>
    </div>

    <input
      ref="picker"
      type="file"
      accept="audio/*,.mp3,.m4a,.flac,.ogg,.wav"
      multiple
      hidden
      @change="onPick"
    >

    <div v-if="uploads.items.length" class="list">
      <div v-for="item in uploads.items" :key="item.key" class="item" :class="item.status">
        <div class="meta">
          <b>{{ item.name }}</b>
          <i>{{ formatSize(item.size) }}</i>
        </div>

        <div class="bar">
          <div class="fill" :style="{ width: item.progress + '%' }" />
        </div>

        <span class="status">{{ statusText(item) }}</span>

        <button
          class="remove"
          :disabled="item.status === 'loading'"
          :title="t('files.removeFromList')"
          @click="uploads.removeItem(item.key)"
        >
          <Icon name="x" :size="14" stroke-width="2" />
        </button>
      </div>

      <div class="actions">
        <BaseButton :disabled="uploads.running" @click="uploads.clear()">
          {{ t('files.clearList') }}
        </BaseButton>

        <BaseButton
          variant="primary"
          :disabled="uploads.running || uploads.waitingCount === 0"
          @click="uploads.start()"
        >
          {{ uploads.running ? t('files.uploading') : t('files.upload', { n: uploads.waitingCount }) }}
        </BaseButton>
      </div>
    </div>
</template>
  </div>

  <PlaylistPickerModal
    v-if="choosing"
    :title="t('files.where')"
    :submit-text="t('common.choose')"
    :initial="uploads.playlistIds"
    :save="(ids) => { uploads.playlistIds = ids }"
    @close="choosing = false"
  />
</template>

<style scoped lang="scss">
.msg {
  padding: 22px 8px;
  color: var(--muted);
  font-size: 12.5px;
}

.error { color: var(--warn); }

.center {
  max-width: 520px;
  margin: 6vh auto 0;
  text-align: center;

  &.wide {
    max-width: 600px;
    margin-top: 3vh;
  }
}

.title {
  margin: 0 0 6px;
  font-size: 15px;
}

.note {
  margin: 0 0 18px;
  font-size: 12.5px;
  line-height: 1.6;
  color: var(--muted);
}

.first-pick {
  max-width: 300px;
  margin: 0 auto;
}

.target {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 9px;
  height: 36px;
  padding: 0 12px;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  background: var(--control);
  color: var(--text);
  font-size: 12.5px;
  text-align: left;

  svg { margin: 0; flex: none; color: var(--muted); }

  span {
    flex: 1;
    min-width: 0;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &:hover:not(:disabled) { border-color: var(--hover-line); }
  &:disabled { opacity: .5; cursor: default; }
}

.author-field {
  display: grid;
  gap: 7px;
  max-width: 300px;
  margin: 16px auto 18px;
  text-align: left;
  font-size: 12.5px;
  color: var(--muted);

  input {
    min-width: 0;
    height: 36px;
    padding: 0 12px;
    background: var(--control);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    color: var(--text);

    &::placeholder { color: var(--muted); }
    &:focus { outline: none; border-color: var(--accent); }
    &:disabled { opacity: .5; }
  }
}

.drop {
  margin-top: 28px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 44px 28px;
  border: 1px dashed var(--line);
  border-radius: 12px;
  color: var(--muted);
  font-size: 12.5px;
  line-height: 1.6;
  cursor: pointer;

  * { pointer-events: none; }

  svg {
    margin: 0 0 10px;
    opacity: .6;
  }

  b {
    margin-bottom: 4px;
    font-size: 15px;
    font-weight: 400;
    color: var(--text);
  }

  &:hover,
  &.over {
    border-color: var(--accent);
    color: var(--dim);
    background: var(--accent-soft);
  }
}

.list {
  margin-top: 20px;
  text-align: left;
}

.item {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 80px 70px 26px;
  align-items: center;
  gap: 12px;
  padding: 10px 2px;
  border-bottom: 1px solid var(--line-soft);
  font-size: 12.5px;

  &:last-of-type { border-bottom: 0; }
}

.meta {
  min-width: 0;

  b {
    display: block;
    font-weight: 400;
    color: var(--dim);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  i {
    display: block;
    margin-top: 2px;
    font-style: normal;
    font-size: 11.5px;
    color: var(--muted);
  }
}

.bar {
  height: 3px;
  border-radius: 2px;
  background: var(--raise-2);
  overflow: hidden;
}

.fill {
  height: 100%;
  background: var(--accent);
}

.status {
  font-size: 11.5px;
  color: var(--muted);
  text-align: right;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.item.done .status { color: var(--dim); }
.item.error .status { color: var(--warn); }
.item.error .bar { visibility: hidden; }

.remove {
  width: 26px;
  height: 26px;
  display: grid;
  place-items: center;
  border-radius: 6px;
  color: var(--muted);

  svg { margin: 0; }

  &:hover:not(:disabled) {
    background: var(--raise-2);
    color: var(--warn);
  }

  &:disabled {
    opacity: .3;
    cursor: default;
  }
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 16px;
}
</style>
