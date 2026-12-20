<script setup>
import { ref, computed } from 'vue'
import BaseModal from '@/shared/ui/BaseModal.vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import CoverPicker from '@/components/CoverPicker.vue'
import { formatTime, formatSize, formatDate } from '@/shared/lib/format'
import { useLibraryStore } from '@/stores/library'
import { usePlaylistsStore } from '@/stores/playlists'
import { t, intl } from '@/i18n'
import Icon from '@/shared/ui/Icon.vue'
import { copyText } from '@/shared/lib/clipboard'
import { useNotifyStore } from '@/stores/notify'

const props = defineProps({
  track: { type: Object, required: true },
})

const emit = defineEmits(['close'])

const library = useLibraryStore()
const playlists = usePlaylistsStore()

const current = computed(() => library.byId(props.track.id) ?? props.track)

const playlistName = computed(() => playlists.byId(current.value.playlistId)?.name ?? '—')

const source = computed(() => {
  if (!current.value.sourceType) return t('trackInfo.manual')
  return current.value.status === 'pending'
    ? t('trackInfo.pending', { source: current.value.sourceType })
    : current.value.sourceType
})

const fullName = computed(() => [current.value.author, current.value.name].filter(Boolean).join(' — '))
const copied = ref(false)
let copiedTimer = null

async function copyName() {
  try {
    await copyText(fullName.value)
    copied.value = true
    clearTimeout(copiedTimer)
    copiedTimer = setTimeout(() => { copied.value = false }, 1600)
  } catch {
    useNotifyStore().error(t('trackInfo.copyFailed'))
  }
}

const file = computed(() => {
  const f = current.value.file
  if (!f) return null

  return [
    f.format?.toUpperCase(),
    f.bitrate && `${f.bitrate} kbps`,
    f.sampleRate && t('trackInfo.khz', { n: (f.sampleRate / 1000).toLocaleString(intl()) }),
    f.channels === 1 ? t('trackInfo.mono') : f.channels === 2 ? t('trackInfo.stereo') : f.channels && t('trackInfo.channels', { n: f.channels }),
    formatSize(f.size),
  ].filter(Boolean).join(' · ')
})

</script>

<template>
  <BaseModal :title="t('common.info')" @close="emit('close')">
    <CoverPicker :cover-id="current.coverId" readonly />

    <button type="button" class="copy" :class="{ done: copied }" :title="t('trackInfo.copy')" @click="copyName">
      <span class="text">{{ fullName }}</span>
      <span class="state">
        <Icon :name="copied ? 'check' : 'copy'" :size="14" stroke-width="2" />
        {{ copied ? t('trackInfo.copied') : t('trackInfo.copyShort') }}
      </span>
    </button>

    <dl class="info">
      <dt>{{ t('common.name') }}</dt>
      <dd>{{ current.name }}</dd>

      <dt>{{ t('common.author') }}</dt>
      <dd>{{ current.author || '—' }}</dd>

      <dt>{{ t('trackInfo.duration') }}</dt>
      <dd>{{ formatTime(current.duration) }}</dd>

      <dt>{{ t('trackInfo.playlist') }}</dt>
      <dd>{{ playlistName }}</dd>

      <dt>{{ t('trackInfo.added') }}</dt>
      <dd>{{ formatDate(current.createdAt) }}</dd>

      <dt>{{ t('trackInfo.updated') }}</dt>
      <dd>{{ formatDate(current.updatedAt) }}</dd>

      <dt>{{ t('trackInfo.source') }}</dt>
      <dd>{{ source }}</dd>

      <dt>{{ t('trackInfo.file') }}</dt>
      <dd>{{ file ?? t('trackInfo.notDownloaded') }}</dd>
    </dl>

    <template #footer>
      <BaseButton variant="primary" @click="emit('close')">{{ t('common.close') }}</BaseButton>
</template>
  </BaseModal>
</template>

<style scoped lang="scss">
.copy {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0 0 16px;
  padding: 9px 12px;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  background: var(--control);
  text-align: left;
  font-size: 12.5px;
  transition: border-color .12s, background-color .12s;

  .text {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  .state {
    flex: none;
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 11.5px;
    color: var(--muted);

    svg { margin: 0; }
  }

  &:hover {
    border-color: var(--hover-line);

    .state { color: var(--text); }
  }

  &.done {
    border-color: var(--accent-line);
    background: var(--accent-soft);

    .state { color: var(--accent-text); }
  }
}

.info {
  display: grid;
  grid-template-columns: 110px minmax(0, 1fr);
  gap: 9px 12px;
  margin: 0;
  font-size: 12.5px;

  dt { color: var(--muted); }

  dd {
    margin: 0;
    overflow-wrap: anywhere;
  }

  a {
    margin-left: 6px;
    color: var(--accent);
  }
}
</style>
