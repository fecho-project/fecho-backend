<script setup>
import { ref, computed, watch } from 'vue'
import QueueRow from '@/components/player/QueueRow.vue'
import TrackInfoModal from '@/components/track/TrackInfoModal.vue'
import BaseMenu from '@/shared/ui/BaseMenu.vue'
import MenuItem from '@/shared/ui/MenuItem.vue'
import MenuDivider from '@/shared/ui/MenuDivider.vue'
import { downloadTrack } from '@/shared/api/tracks'
import { useNotifyStore } from '@/stores/notify'
import Icon from '@/shared/ui/Icon.vue'
import { useVirtualList } from '@/shared/lib/virtualList'
import { useRowDrag } from '@/shared/lib/rowDrag'
import { usePlayerStore } from '@/stores/player'
import { t } from '@/i18n'

const player = usePlayerStore()

const ROW_HEIGHT = 60

const listEl = ref(null)
const { range } = useVirtualList(listEl, () => player.queue.length, ROW_HEIGHT)

const visible = computed(() => player.queue
  .slice(range.value.start, range.value.end)
  .map((id, k) => {
    const index = range.value.start + k
    return { id, index, track: player.trackById(id), current: index === player.index }
  }))

const rows = computed(() => player.queue.map((_, i) => ({ id: String(i) })))

const { drag, bind: bindDrag, isSuppressed } = useRowDrag({
  listEl,
  items: () => rows.value,
  rowHeight: ROW_HEIGHT,
  enabled: () => true,
  onDrop(id, afterId) {
    const from = Number(id)
    const after = afterId === null ? -1 : Number(afterId)
    player.move(from, after < from ? after + 1 : after)
  },
})

watch(listEl, bindDrag)

const notify = useNotifyStore()
const menu = ref(null)
const informing = ref(null)

function openMenu(event, item) {
  if (isSuppressed()) return
  menu.value = { x: event.clientX, y: event.clientY, ...item }
}

function closeMenu() {
  menu.value = null
}

function menuPlay() {
  player.playAt(menu.value.index)
  closeMenu()
}

function menuPlayNext() {
  const from = menu.value.index
  const now = player.index
  player.move(from, from < now ? now : now + 1)
  closeMenu()
}

function menuInfo() {
  informing.value = menu.value.track
  closeMenu()
}

async function menuDownload() {
  const track = menu.value.track
  closeMenu()
  notify.info(t('list.downloading', { name: track.name }))
  try {
    await downloadTrack(track)
  } catch {
    notify.error(t('list.downloadFailed', { name: track.name }))
  }
}

function menuRemove() {
  player.removeAt(menu.value.index)
  closeMenu()
}

const dragged = computed(() => {
  if (!drag.value) return null
  const index = Number(drag.value.id)
  const id = player.queue[index]
  return { id, index, track: player.trackById(id), current: index === player.index }
})
</script>

<template>
  <div class="queue">
    <p v-if="player.queue.length === 0" class="msg">
      {{ t('queue.empty') }}
    </p>

    <div
      v-else
      ref="listEl"
      class="vlist"
      :class="{ dragging: drag }"
      :style="{ height: `${player.queue.length * ROW_HEIGHT}px` }"
    >
      <div class="window" :style="{ transform: `translateY(${range.start * ROW_HEIGHT}px)` }">
        <QueueRow
          v-for="item in visible"
          :key="`${item.index}:${item.id}`"
          :data-id="String(item.index)"
          :class="{ 'drag-source': drag?.id === String(item.index) }"
          :item="item"
          :playing="player.playing"
          @play="player.playAt(item.index)"
          @remove="player.removeAt(item.index)"
          @menu="(event) => openMenu(event, item)"
        />
      </div>

      <div v-if="drag && drag.lineY !== null" class="drop-line" :style="{ top: `${drag.lineY - 1}px` }" />
      <div v-if="dragged" class="drag-ghost" :style="{ transform: `translateY(${drag.ghostY}px)` }">
        <QueueRow :item="dragged" :playing="player.playing" />
      </div>
    </div>

    <BaseMenu v-if="menu" :x="menu.x" :y="menu.y" @close="closeMenu">
      <div class="menu-head">
        <b>{{ menu.track?.name ?? '…' }}</b>
        <i>{{ menu.track?.author ?? '—' }}</i>
      </div>

      <MenuDivider />

      <MenuItem @click="menuPlay">
        <template #icon><Icon name="play" />
</template>
        {{ t('list.play') }}
      </MenuItem>

      <MenuItem v-if="!menu.current && menu.index !== player.index + 1" @click="menuPlayNext">
        <template #icon>
<Icon name="list-start" />
</template>
        {{ t('list.playNextOne') }}
      </MenuItem>

      <!-- трек из поиска (предпрослушка) — не из библиотеки: ни информации, ни файла -->
      <template v-if="menu.track && !menu.track.preview">
        <MenuDivider />

        <MenuItem @click="menuInfo">
          <template #icon><Icon name="info" />
</template>
          {{ t('common.infoDots') }}
        </MenuItem>

        <MenuItem v-if="menu.track.status !== 'pending'" @click="menuDownload">
          <template #icon>
<Icon name="download" />
</template>
          {{ t('list.download') }}
        </MenuItem>
      </template>

      <template v-if="!menu.current">
        <MenuDivider />

        <MenuItem danger @click="menuRemove">
          <template #icon><Icon name="x" />
</template>
          {{ t('queue.remove') }}
        </MenuItem>
      </template>
    </BaseMenu>

    <TrackInfoModal v-if="informing" :track="informing" @close="informing = null" />
  </div>
</template>

<style scoped lang="scss">
.queue {
  max-width: 720px;
  margin: 0 auto;
}

.msg {
  margin: 0;
  padding: 10px 8px;
  font-size: 12.5px;
  line-height: 1.6;
  color: var(--muted);
}

.vlist { position: relative; }

.window {
  position: absolute;
  inset: 0 0 auto;
  will-change: transform;
}

.vlist {
  user-select: none;
  -webkit-user-select: none;
  -webkit-touch-callout: none;

  &.dragging { cursor: grabbing; }

  :deep(.drag-source) { opacity: .3; }
}

.menu-head {
  max-width: 240px;
  padding: 6px 10px 8px;

  b, i {
    display: block;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  b { font-weight: 500; font-size: 12.5px; }

  i {
    margin-top: 2px;
    font-style: normal;
    font-size: 11.5px;
    color: var(--muted);
  }
}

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
</style>
