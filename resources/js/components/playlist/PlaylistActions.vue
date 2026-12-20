<script setup>
import { ref, computed } from 'vue'
import BaseMenu from '@/shared/ui/BaseMenu.vue'
import MenuItem from '@/shared/ui/MenuItem.vue'
import MenuDivider from '@/shared/ui/MenuDivider.vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseSelect from '@/shared/ui/BaseSelect.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import ConfirmDialog from '@/shared/ui/ConfirmDialog.vue'
import Icon from '@/shared/ui/Icon.vue'
import CoverPicker from '@/components/CoverPicker.vue'
import PlaylistCover from '@/components/playlist/PlaylistCover.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import { setCover, removeCover } from '@/shared/api/covers'
import { formatDate, plural, TRACKS, PLAYLISTS } from '@/shared/lib/format'
import { usePlaylistsStore } from '@/stores/playlists'
import { t } from '@/i18n'
import ImageViewer from '@/shared/ui/ImageViewer.vue'

const props = defineProps({
  kind: { type: String, required: true },
  item: { type: Object, required: true },
  x: { type: Number, required: true },
  y: { type: Number, required: true },
  align: { type: String, default: 'start' },
})

const emit = defineEmits(['close', 'deleted'])

const playlists = usePlaylistsStore()

const step = ref('menu')
const viewing = ref(false)

const isFolder = computed(() => props.kind === 'folder')
const isDefault = computed(() => props.kind === 'default')

const editName = ref(props.item.name)
const editBusy = ref(false)
const editError = ref('')

async function saveEdit() {
  const name = editName.value.trim()
  if (!name) return

  editBusy.value = true
  editError.value = ''

  try {
    if (name !== props.item.name) {
      await (isFolder.value
        ? playlists.renameFolder(props.item.id, name)
        : playlists.renamePlaylist(props.item.id, name))
    }
    emit('close')
  } catch (e) {
    editError.value = e.response?.data?.errors?.name?.[0]
      ?? e.response?.data?.message
      ?? t('common.saveFailed')
  } finally {
    editBusy.value = false
  }
}

const NO_FOLDER = 'none'

const folderOptions = computed(() => [
  { value: NO_FOLDER, label: t('playlist.noFolder') },
  ...playlists.folders.map((f) => ({ value: f.id, label: f.name })),
])

const targetFolder = ref(props.item.folderId ?? NO_FOLDER)
const moveBusy = ref(false)
const moveError = ref('')

async function saveMove() {
  moveBusy.value = true
  moveError.value = ''

  try {
    const folderId = targetFolder.value === NO_FOLDER ? null : targetFolder.value
    await playlists.movePlaylist(props.item.id, folderId)
    emit('close')
  } catch (e) {
    moveError.value = t('playlist.moveFailed')
  } finally {
    moveBusy.value = false
  }
}

const typeText = computed(() => {
  if (isFolder.value) return t('playlist.typeFolder')
  if (isDefault.value) return t('playlist.typeDefault')
  return t('playlist.typePlaylist')
})

const insideText = computed(() => (isFolder.value
  ? plural(playlists.playlistsInFolder(props.item.id).length, PLAYLISTS)
  : plural(props.item.tracksCount, TRACKS)))

const current = computed(() => (isFolder.value
  ? playlists.folderById(props.item.id)
  : playlists.byId(props.item.id)) ?? props.item)

async function changeCover(file) {
  const coverId = await setCover(isFolder.value ? 'folders' : 'playlists', props.item.id, file)
  playlists.patchCover(props.kind, props.item.id, coverId)
}

async function resetCover() {
  await removeCover(isFolder.value ? 'folders' : 'playlists', props.item.id)
  playlists.patchCover(props.kind, props.item.id, null)
}

const deleteBusy = ref(false)
const deleteError = ref('')

const deleteText = computed(() => (isFolder.value
  ? t('playlist.deleteFolderText', { name: props.item.name })
  : t('playlist.deletePlaylistText', { name: props.item.name })))

function cancelDelete() {
  if (!deleteBusy.value) emit('close')
}

async function confirmDelete() {
  deleteBusy.value = true
  deleteError.value = ''

  try {
    if (isFolder.value) await playlists.removeFolder(props.item.id)
    else await playlists.removePlaylist(props.item.id)

    emit('deleted')
    emit('close')
  } catch (e) {
    deleteError.value = t('common.deleteFailed')
  } finally {
    deleteBusy.value = false
  }
}
</script>

<template>
  <BaseMenu
    v-if="step === 'menu'"
    :x="x"
    :y="y"
    :align="align"
    @close="emit('close')"
  >
    <div class="head">{{ item.name }}</div>

    <MenuDivider />

    <MenuItem v-if="!isDefault" @click="step = 'edit'">
      <template #icon><Icon name="pencil" />
</template>
      {{ t('common.editDots') }}
    </MenuItem>

    <MenuItem v-if="kind === 'playlist'" @click="step = 'move'">
      <template #icon>
<Icon name="folder-input" />
</template>
      {{ t('playlist.moveDots') }}
    </MenuItem>

    <MenuItem @click="step = 'info'">
      <template #icon>
<Icon name="info" />
</template>
      {{ t('common.infoDots') }}
    </MenuItem>

    <template v-if="!isDefault">
      <MenuDivider />

      <MenuItem danger @click="step = 'delete'">
        <template #icon><Icon name="trash-2" />
</template>
        {{ t('common.delete') }}
      </MenuItem>
    </template>
  </BaseMenu>

  <BaseModal
    v-else-if="step === 'edit'"
    :title="isFolder ? t('playlist.editFolder') : t('playlist.editPlaylist')"
    @close="emit('close')"
  >
    <CoverPicker
      :cover-id="current.coverId"
      :icon="isFolder ? 'folder' : 'list-music'"
      :change="changeCover"
      :remove="resetCover"
    />

    <form @submit.prevent="saveEdit">
      <BaseField v-model="editName" :label="t('common.name')" :error="editError" />
    </form>

    <template #footer>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="editBusy || !editName.trim()" @click="saveEdit">
        {{ editBusy ? t('common.saving') : t('common.save') }}
      </BaseButton>
</template>
  </BaseModal>

  <BaseModal v-else-if="step === 'move'" :title="t('playlist.moveTitle')" @close="emit('close')">
    <BaseSelect v-model="targetFolder" :options="folderOptions" />
    <p v-if="moveError" class="error">{{ moveError }}</p>

    <template #footer>
      <BaseButton @click="emit('close')">{{ t('common.cancel') }}</BaseButton>
      <BaseButton variant="primary" :disabled="moveBusy" @click="saveMove">
        {{ moveBusy ? t('common.saving') : t('playlist.move') }}
      </BaseButton>
</template>
  </BaseModal>

  <BaseModal v-else-if="step === 'info'" :title="t('common.info')" @close="emit('close')">
    <!-- свою обложку можно развернуть на весь экран -->
    <PlaylistCover
      class="info-cover"
      :class="{ zoomable: current.coverId }"
      :kind="kind"
      :cover-id="current.coverId"
      @click="current.coverId && (viewing = true)"
    />
    <ImageViewer v-if="viewing" :image-id="current.coverId" @close="viewing = false" />

    <dl class="info">
      <dt>{{ t('common.name') }}</dt>
      <dd>{{ item.name }}</dd>

      <dt>{{ t('common.type') }}</dt>
      <dd>{{ typeText }}</dd>

      <dt>{{ t('playlist.inside') }}</dt>
      <dd>{{ insideText }}</dd>

      <dt>{{ isFolder ? t('playlist.createdFolder') : t('playlist.createdPlaylist') }}</dt>
      <dd>{{ formatDate(item.createdAt) }}</dd>

      <dt>{{ isFolder ? t('playlist.updatedFolder') : t('playlist.updatedPlaylist') }}</dt>
      <dd>{{ formatDate(current.updatedAt ?? item.createdAt) }}</dd>
    </dl>

    <template #footer>
      <BaseButton variant="primary" @click="emit('close')">{{ t('common.close') }}</BaseButton>
</template>
  </BaseModal>

  <ConfirmDialog
    v-else-if="step === 'delete'"
    :title="isFolder ? t('playlist.deleteFolder') : t('playlist.deletePlaylist')"
    :text="deleteText"
    :confirm-text="t('common.delete')"
    danger
    :busy="deleteBusy"
    :error="deleteError"
    @confirm="confirmDelete"
    @cancel="cancelDelete"
  />
</template>

<style scoped lang="scss">
.head {
  padding: 8px 10px 4px;
  font-size: 12.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.error {
  margin: 10px 0 0;
  font-size: 12.5px;
  color: var(--warn);
}

.info-cover {
  width: 168px;
  margin: 0 auto 16px;

  &.zoomable { cursor: zoom-in; }
}

.info {
  display: grid;
  grid-template-columns: 100px minmax(0, 1fr);
  gap: 10px 14px;
  margin: 0;
  font-size: 12.5px;

  dt { color: var(--muted); }
  dd {
    margin: 0;
    word-break: break-word;
  }
}
</style>
