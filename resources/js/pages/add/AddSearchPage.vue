<script setup>
import { ref, computed } from 'vue'
import BaseSelect from '@/shared/ui/BaseSelect.vue'
import BaseField from '@/shared/ui/BaseField.vue'
import Icon from '@/shared/ui/Icon.vue'
import PlaylistPickerModal from '@/components/playlist/PlaylistPickerModal.vue'
import { formatTime } from '@/shared/lib/format'
import { useWorldSearchStore } from '@/stores/worldSearch'
import { usePlayerStore } from '@/stores/player'
import { usePlaylistsStore } from '@/stores/playlists'
import { t } from '@/i18n'
import BaseLoader from '@/shared/ui/BaseLoader.vue'

const search = useWorldSearchStore()
const player = usePlayerStore()
const playlists = usePlaylistsStore()

search.loadSources()

const sourceOptions = computed(() =>
  search.sources.map((s) => ({ value: s.id, label: s.name })),
)

const adding = ref(null)

function submit() {
  search.search()
}

function play(item) {
  player.playFrom(item.id, [item], t('search.label'))
}

function isCurrent(item) {
  return player.currentId === item.id
}

function openAdd(item) {
  if (!playlists.list.length) playlists.load()
  adding.value = item
}
</script>

<template>
  <div class="search">
    <form class="bar" @submit.prevent="submit">
      <BaseSelect
        v-model="search.source"
        class="source"
        :options="sourceOptions"
        :placeholder="t('add.source')"
      />
      <BaseField v-model="search.query" class="query" :placeholder="t('search.placeholder')" />
      <button
        type="submit"
        class="square"
        :title="t('search.submit')"
        :disabled="!search.query.trim() || !search.source || search.loading"
      >
        <Icon :name="search.loading ? 'loader-circle' : 'search'" :size="16" stroke-width="1.8" :class="{ spin: search.loading }" />
      </button>
    </form>

    <BaseLoader v-if="search.loading" />

    <p v-if="search.sourcesError" class="msg error">
      {{ search.sourcesError }}
      <button class="link" @click="search.loadSources()">{{ t('common.retry') }}</button>
    </p>

    <p v-else-if="search.error" class="msg error">{{ search.error }}</p>

    <p v-else-if="search.sourcesLoaded && !search.sources.length" class="msg">
      {{ t('search.noSources') }}
    </p>

    <p v-else-if="!search.searched" class="msg">
      {{ t('search.note') }}
    </p>

    <p v-else-if="search.items.length === 0" class="msg">{{ t('search.notFound') }}</p>

    <div v-else class="list" :class="{ dim: search.loading }">
      <div
        v-for="item in search.items"
        :key="item.id"
        class="row"
        :class="{ current: isCurrent(item), off: !item.playable }"
      >
        <button
          class="cover"
          :style="item.cover ? { backgroundImage: `url(${item.cover})` } : null"
          :disabled="!item.playable"
          :title="item.playable ? t('search.listen') : t('search.notPlayable')"
          @click="play(item)"
        >
          <span class="icon" :class="{ shown: !item.cover || isCurrent(item) }">
            <svg v-if="isCurrent(item) && player.playing" viewBox="0 0 24 24" fill="currentColor">
              <rect x="6" y="4.5" width="4" height="15" /><rect x="14" y="4.5" width="4" height="15" />
            </svg>
            <svg v-else viewBox="0 0 24 24" fill="currentColor">
              <path d="M7 4.5v15l13-7.5z" />
            </svg>
          </span>
        </button>

        <div class="meta">
          <b>{{ item.name }}</b>
          <i>{{ item.author ?? '—' }}</i>
        </div>

        <span class="time">{{ item.duration ? formatTime(item.duration) : '' }}</span>

        <button
          class="square add"
          :class="{ done: item.inLibrary }"
          :disabled="!item.playable"
          :title="item.inLibrary ? t('search.addAgain') : t('search.add')"
          @click="openAdd(item)"
        >
          <Icon :name="item.inLibrary ? 'check' : 'plus'" :size="16" stroke-width="1.8" />
        </button>
      </div>
    </div>

    <PlaylistPickerModal
      v-if="adding"
      :subject="adding.author ? `${adding.name} — ${adding.author}` : adding.name"
      :save="(ids) => search.add(adding, ids)"
      @close="adding = null"
    />
  </div>
</template>

<style scoped lang="scss">
.search {
  max-width: 640px;
  margin: 0 auto;
}

.bar {
  display: flex;
  align-items: flex-start;
  gap: 6px;
  margin-bottom: 8px;
}

.source {
  width: 170px;
  flex: none;
}

.query {
  flex: 1;
  min-width: 0;
  margin-bottom: 0;
}

.square {
  width: 36px;
  height: 36px;
  flex: none;
  display: grid;
  place-items: center;
  background: var(--control);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  color: var(--dim);

  svg { margin: 0; }

  &:hover:not(:disabled) {
    border-color: var(--hover-line);
    color: var(--text);
  }

  &:disabled {
    opacity: .45;
    cursor: default;
  }
}

.msg {
  padding: 22px 8px;
  margin: 0;
  font-size: 12.5px;
  line-height: 1.6;
  color: var(--muted);
  text-align: center;

  &.error { color: var(--warn); }
}

.link {
  margin-left: 6px;
  color: var(--accent);
  text-decoration: underline;
}

.list {
  margin-top: 6px;
  transition: opacity .15s;

  &.dim { opacity: .5; }
}

.row {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr) 46px 36px;
  align-items: center;
  gap: 13px;
  height: 58px;
  margin-bottom: 2px;
  padding: 0 8px;
  border: 1px solid transparent;
  border-radius: 9px;

  &:hover {
    background: var(--row-hover);

    .icon { opacity: 1; }
  }

  &.current {
    background: var(--accent-soft);
    border-color: var(--accent-line);

    .meta b { color: var(--accent-text); }
  }

  &.off { opacity: .5; }
}

.cover {
  position: relative;
  width: 44px;
  height: 44px;
  display: grid;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 7px;
  background: var(--raise-2) center / cover no-repeat;
  color: var(--dim);
  overflow: hidden;

  &:disabled { cursor: default; }
}

.icon {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  opacity: 0;
  transition: opacity .12s;

  svg { width: 17px; height: 17px; }

  .cover[style] & {
    background: rgba(10, 10, 12, .55);
    color: #fff;
  }

  &.shown { opacity: 1; }
}

.meta {
  min-width: 0;

  b, i {
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  b { font-weight: 400; }

  i {
    margin-top: 3px;
    font-style: normal;
    font-size: 12.5px;
    color: var(--muted);
  }
}

.time {
  font-size: 12.5px;
  color: var(--muted);
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.add.done {
  color: var(--accent);
  border-color: var(--accent-line);
}

.spin { animation: spin 1.1s linear infinite; }

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>
