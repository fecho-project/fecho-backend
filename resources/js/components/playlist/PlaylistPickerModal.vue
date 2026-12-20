<script setup>
import { ref, computed, watch } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import PlaylistCover from '@/components/playlist/PlaylistCover.vue'
import { plural, TRACKS, PLAYLISTS } from '@/shared/lib/format'
import { usePlaylistsStore } from '@/stores/playlists'
import { t } from '@/i18n'

const props = defineProps({
  title: { type: String, default: '' },
  subject: { type: String, default: '' },
  submitText: { type: String, default: '' },
  initial: { type: Array, default: null },
  save: { type: Function, required: true },
})

const emit = defineEmits(['close'])

const playlists = usePlaylistsStore()

const MODE_KEY = 'fecho.picker-mode'
const mode = ref(localStorage.getItem(MODE_KEY) === 'flat' ? 'flat' : 'folders')
watch(mode, (value) => { try { localStorage.setItem(MODE_KEY, value) } catch { } })

const selected = ref(new Set(props.initial ?? (playlists.defaultPlaylist ? [playlists.defaultPlaylist.id] : [])))
const query = ref('')
const opened = ref(new Set())
const busy = ref(false)
const creating = ref(false)
const error = ref('')

const collator = new Intl.Collator('ru', { sensitivity: 'base', numeric: true })
const byName = (a, b) => collator.compare(a.name, b.name)

const q = computed(() => query.value.trim().toLowerCase())
const matches = (item) => !q.value || item.name.toLowerCase().includes(q.value)

const defaultPlaylist = computed(() => playlists.defaultPlaylist)
const others = computed(() => playlists.list.filter((p) => !p.isDefault).sort(byName))

const flatList = computed(() => others.value.filter(matches))

const tree = computed(() => {
  const folders = [...playlists.folders].sort(byName).map((folder) => {
    const inside = others.value.filter((p) => p.folderId === folder.id)
    const shown = matches(folder) ? inside : inside.filter(matches)
    return { folder, playlists: shown, all: inside, visible: matches(folder) || shown.length > 0 }
  }).filter((f) => f.visible)

  const loose = others.value.filter((p) => !p.folderId && matches(p))
  return { folders, loose }
})

const showDefault = computed(() => defaultPlaylist.value && matches(defaultPlaylist.value))

const nothingFound = computed(() => q.value && !showDefault.value && (mode.value === 'flat'
  ? flatList.value.length === 0
  : tree.value.folders.length === 0 && tree.value.loose.length === 0))

const canCreate = computed(() => q.value
  && !playlists.list.some((p) => p.name.trim().toLowerCase() === q.value))

function toggle(id) {
  const next = new Set(selected.value)
  next.has(id) ? next.delete(id) : next.add(id)
  selected.value = next
}

function folderState(entry) {
  const ids = entry.all.map((p) => p.id)
  const count = ids.filter((id) => selected.value.has(id)).length
  if (count === 0) return 'none'
  return count === ids.length ? 'all' : 'some'
}

function toggleFolder(entry) {
  const ids = entry.all.map((p) => p.id)
  if (ids.length === 0) return

  const next = new Set(selected.value)
  if (folderState(entry) === 'all') ids.forEach((id) => next.delete(id))
  else ids.forEach((id) => next.add(id))
  selected.value = next
}

function toggleOpen(folderId) {
  const next = new Set(opened.value)
  next.has(folderId) ? next.delete(folderId) : next.add(folderId)
  opened.value = next
}

const isOpen = (folderId) => Boolean(q.value) || opened.value.has(folderId)

const chosen = computed(() => playlists.list.filter((p) => selected.value.has(p.id)))

async function create() {
  creating.value = true
  error.value = ''

  try {
    const playlist = await playlists.createPlaylist(query.value.trim())
    selected.value = new Set([...selected.value, playlist.id])
    query.value = ''
  } catch (e) {
    error.value = e.response?.data?.errors?.name?.[0] ?? t('picker.createFailed')
  } finally {
    creating.value = false
  }
}

async function submit() {
  if (selected.value.size === 0 || busy.value) return

  busy.value = true
  error.value = ''

  try {
    await props.save([...selected.value])
    emit('close')
  } catch (e) {
    const errors = e.response?.data?.errors
    error.value = (errors && Object.values(errors)[0]?.[0])
      ?? e.response?.data?.message
      ?? t('common.saveFailed')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <BaseModal :title="title || t('picker.title')" @close="emit('close')">
    <p v-if="subject" class="subject">{{ subject }}</p>

    <div class="tools">
      <label class="search">
        <Icon name="search" :size="14" stroke-width="1.8" />
        <input v-model="query" type="text" :placeholder="t('picker.placeholder')" autofocus>
        <button v-if="query" type="button" class="clear" :title="t('common.clear')" @click="query = ''">
          <Icon name="x" :size="13" stroke-width="2" />
        </button>
      </label>

      <div class="modes">
        <button type="button" :class="{ on: mode === 'folders' }" :title="t('playlistsSide.withFolders')" @click="mode = 'folders'">
          <Icon name="folder-tree" :size="15" stroke-width="1.8" />
        </button>
        <button type="button" :class="{ on: mode === 'flat' }" :title="t('playlistsSide.flat')" @click="mode = 'flat'">
          <Icon name="list" :size="15" stroke-width="1.8" />
        </button>
      </div>
    </div>

    <div class="list">
      <button v-if="showDefault" type="button" class="item" @click="toggle(defaultPlaylist.id)">
        <span class="box" :class="{ on: selected.has(defaultPlaylist.id) }">
          <Icon v-if="selected.has(defaultPlaylist.id)" name="check" :size="12" stroke-width="3" />
        </span>
        <PlaylistCover class="mini" kind="default" :size="128" />
        <span class="name">{{ defaultPlaylist.name }}</span>
        <span class="count">{{ plural(defaultPlaylist.tracksCount, TRACKS) }}</span>
      </button>

      <template v-if="mode === 'flat'">
        <button v-for="p in flatList" :key="p.id" type="button" class="item" @click="toggle(p.id)">
          <span class="box" :class="{ on: selected.has(p.id) }">
            <Icon v-if="selected.has(p.id)" name="check" :size="12" stroke-width="3" />
          </span>
          <PlaylistCover class="mini" kind="playlist" :cover-id="p.coverId" :size="128" />
          <span class="name">{{ p.name }}</span>
          <span class="count">{{ plural(p.tracksCount, TRACKS) }}</span>
        </button>
</template>

      <template v-else>
        <template v-for="entry in tree.folders" :key="entry.folder.id">
          <div class="item folder">
            <button type="button" class="chevron" :class="{ open: isOpen(entry.folder.id) }" @click="toggleOpen(entry.folder.id)">
              <Icon name="chevron-right" :size="14" stroke-width="2" />
            </button>
            <button
              type="button"
              class="box"
              :class="{ on: folderState(entry) === 'all', some: folderState(entry) === 'some' }"
              :disabled="entry.all.length === 0"
              :title="t('picker.checkFolder')"
              @click="toggleFolder(entry)"
            >
              <Icon v-if="folderState(entry) === 'all'" name="check" :size="12" stroke-width="3" />
              <Icon v-else-if="folderState(entry) === 'some'" name="minus" :size="12" stroke-width="3" />
            </button>
            <button type="button" class="folder-open" @click="toggleOpen(entry.folder.id)">
              <PlaylistCover class="mini" kind="folder" :cover-id="entry.folder.coverId" :size="128" />
              <span class="name">{{ entry.folder.name }}</span>
              <span class="count">{{ plural(entry.all.length, PLAYLISTS) }}</span>
            </button>
          </div>

          <template v-if="isOpen(entry.folder.id)">
            <button v-for="p in entry.playlists" :key="p.id" type="button" class="item nested" @click="toggle(p.id)">
              <span class="box" :class="{ on: selected.has(p.id) }">
                <Icon v-if="selected.has(p.id)" name="check" :size="12" stroke-width="3" />
              </span>
              <PlaylistCover class="mini" kind="playlist" :cover-id="p.coverId" :size="128" />
              <span class="name">{{ p.name }}</span>
              <span class="count">{{ plural(p.tracksCount, TRACKS) }}</span>
            </button>
            <p v-if="entry.all.length === 0" class="empty nested">{{ t('picker.folderEmpty') }}</p>
</template>
        </template>

        <button v-for="p in tree.loose" :key="p.id" type="button" class="item" @click="toggle(p.id)">
          <span class="box" :class="{ on: selected.has(p.id) }">
            <Icon v-if="selected.has(p.id)" name="check" :size="12" stroke-width="3" />
          </span>
          <PlaylistCover class="mini" kind="playlist" :cover-id="p.coverId" :size="128" />
          <span class="name">{{ p.name }}</span>
          <span class="count">{{ plural(p.tracksCount, TRACKS) }}</span>
        </button>
      </template>

      <p v-if="nothingFound" class="empty">{{ t('common.nothingFound') }}</p>

      <button v-if="canCreate" type="button" class="item create" :disabled="creating" @click="create">
        <span class="plus"><Icon name="plus" :size="14" stroke-width="2" /></span>
        <span class="name">{{ creating ? t('picker.creating') : t('picker.create', { name: query.trim() }) }}</span>
      </button>
    </div>

    <div class="chosen">
      <span class="label">{{ chosen.length ? t('picker.chosen', { n: chosen.length }) : t('picker.none') }}</span>
      <button v-for="p in chosen.slice(0, 6)" :key="p.id" type="button" class="chip" :title="t('common.remove')" @click="toggle(p.id)">
        {{ p.name }}
        <Icon name="x" :size="11" stroke-width="2.4" />
      </button>
      <span v-if="chosen.length > 6" class="more">{{ t('common.andMore', { n: chosen.length - 6 }) }}</span>
    </div>

    <p v-if="error" class="error">{{ error }}</p>

    <template #footer>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="selected.size === 0 || busy" @click="submit">
        {{ busy ? t('common.saving') : (submitText || t('common.add')) }}
      </BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.subject {
  margin: -4px 0 12px;
  font-size: 12.5px;
  color: var(--dim);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.tools {
  display: flex;
  gap: 6px;
  margin-bottom: 8px;
}

.search {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8px;
  height: 36px;
  padding: 0 10px;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  background: var(--control);
  color: var(--muted);

  svg { margin: 0; flex: none; }

  input {
    flex: 1;
    min-width: 0;
    border: 0;
    background: none;
    color: var(--text);
    font-size: 12.5px;

    &::placeholder { color: var(--faint); }
  }

  &:focus-within { border-color: var(--accent-line); }
}

.clear {
  display: grid;
  place-items: center;
  color: var(--muted);

  &:hover { color: var(--text); }
}

.modes {
  display: flex;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  overflow: hidden;

  button {
    width: 36px;
    display: grid;
    place-items: center;
    color: var(--muted);

    svg { margin: 0; }

    &:hover { color: var(--text); }

    &.on {
      background: var(--accent-soft);
      color: var(--accent-text);
    }
  }
}

.list {
  height: min(46vh, 380px);
  overflow: auto;
  margin: 0 -6px;
  padding: 0 6px;
}

.item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  padding: 4px 8px;
  border-radius: var(--radius);
  text-align: left;

  &:hover { background: var(--control); }

  &.nested { padding-left: 34px; }

  &.folder {
    gap: 6px;
    padding-left: 2px;
  }
}

.folder-open {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 10px;
  text-align: left;
}

.chevron {
  width: 22px;
  height: 22px;
  display: grid;
  place-items: center;
  color: var(--muted);
  transition: transform .12s;

  svg { margin: 0; }

  &.open { transform: rotate(90deg); }
}

.box {
  width: 18px;
  height: 18px;
  flex: none;
  display: grid;
  place-items: center;
  border: 1px solid var(--check-line);
  border-radius: 5px;
  color: var(--on-accent);

  svg { margin: 0; }

  &.on, &.some {
    background: var(--accent);
    border-color: var(--accent);
  }

  &:disabled { opacity: .35; cursor: default; }
}

.mini {
  width: 32px;
  flex: none;
  border-radius: 6px;
}

.name {
  flex: 1;
  min-width: 0;
  font-size: 12.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.count {
  flex: none;
  font-size: 11px;
  color: var(--muted);
}

.create {
  color: var(--accent-text);

  .plus {
    width: 32px;
    height: 32px;
    display: grid;
    place-items: center;
    border: 1px dashed var(--accent-line);
    border-radius: 6px;

    svg { margin: 0; }
  }
}

.empty {
  margin: 0;
  padding: 10px 8px;
  font-size: 12px;
  color: var(--muted);

  &.nested { padding-left: 34px; }
}

.chosen {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 5px;
  min-height: 28px;
  margin-top: 10px;
  padding-top: 10px;
  border-top: 1px solid var(--line-soft);

  .label {
    margin-right: 4px;
    font-size: 11.5px;
    color: var(--muted);
  }

  .more {
    font-size: 11.5px;
    color: var(--muted);
  }
}

.chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  height: 24px;
  max-width: 180px;
  padding: 0 8px;
  border-radius: 12px;
  background: var(--accent-soft);
  color: var(--accent-text);
  font-size: 11.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;

  svg { margin: 0; flex: none; }

  &:hover { background: color-mix(in srgb, var(--accent) 25%, transparent); }
}

.error {
  margin: 8px 0 0;
  font-size: 12px;
  color: var(--warn);
}
</style>
