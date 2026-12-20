<script setup>
import CoverImage from '@/shared/ui/CoverImage.vue'
import Icon from '@/shared/ui/Icon.vue'
import { formatTime } from '@/shared/lib/format'
import { t } from '@/i18n'

defineProps({
  item: { type: Object, required: true },
  playing: { type: Boolean, default: false },
})

const emit = defineEmits(['play', 'remove', 'menu'])
</script>

<template>
  <div class="row" :class="{ current: item.current, removable: !item.current }" @contextmenu.prevent="emit('menu', $event)">
    <button class="cover" :class="{ has: item.track?.coverId || item.track?.cover }" @click="emit('play')">
      <CoverImage
        :id="item.track?.preview ? null : item.track?.coverId"
        :src="item.track?.preview ? item.track?.cover : null"
      />
      <span class="icon" :class="{ shown: !(item.track?.coverId || item.track?.cover) || item.current }">
        <svg v-if="item.current && playing" viewBox="0 0 24 24" fill="currentColor">
          <rect x="6" y="4.5" width="4" height="15" /><rect x="14" y="4.5" width="4" height="15" />
        </svg>
        <svg v-else viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15l13-7.5z" /></svg>
      </span>
    </button>

    <div class="meta">
      <b>{{ item.track?.name ?? '…' }}</b>
      <i>{{ item.track?.author ?? '—' }}</i>
    </div>

    <span class="time">{{ formatTime(item.track?.duration) }}</span>

    <span class="end">
      <button
        v-if="!item.current"
        class="remove"
        :title="t('queue.remove')"
        @click="emit('remove')"
      >
        <Icon name="x" :size="14" stroke-width="2" />
      </button>
      <button class="more" :title="t('common.more')" @click.stop="emit('menu', $event)">
        <Icon name="ellipsis-vertical" :size="16" stroke-width="1.8" />
      </button>
    </span>
  </div>
</template>

<style scoped lang="scss">
.row {
  display: grid;
  grid-template-columns: 44px minmax(0, 1fr) 46px;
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
    .remove { opacity: 1; }
  }

  &.removable:hover .time { opacity: 0; }

  @media (hover: none), (max-width: 760px) {
    grid-template-columns: 44px minmax(0, 1fr) auto 28px;
    gap: 10px;
    padding-right: 0;

    &.removable:hover .time { opacity: 1; }
  }

  &.current {
    background: var(--accent-soft);
    border-color: var(--accent-line);

    .meta b { color: var(--accent-text); }
  }
}

.cover {
  position: relative;
  overflow: hidden;
  width: 44px;
  height: 44px;
  display: grid;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 7px;
  background: var(--raise-2);
  color: var(--dim);

  svg { width: 17px; height: 17px; }

  &:hover {
    color: var(--text);
    border-color: var(--line-light);
  }
}

.icon {
  position: absolute;
  inset: 0;
  z-index: 1;
  display: grid;
  place-items: center;
  opacity: 0;
  transition: opacity .12s;

  &.shown { opacity: 1; }

  .has & {
    background: rgba(10, 10, 12, .5);
    color: #fff;
  }
}

.meta {
  min-width: 0;

  b, i {
    display: block;
    overflow: hidden;
    white-space: nowrap;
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
  padding-right: 10px;
}

.remove {
  width: 28px;
  height: 28px;
  display: grid;
  place-items: center;
  border-radius: 7px;
  color: var(--muted);
  opacity: 0;

  svg { margin: 0; }

  &:hover {
    background: var(--raise-2);
    color: var(--text);
  }

  @media (hover: none), (max-width: 760px) { display: none; }
}

.time { grid-area: 1 / 3; }

.end {
  grid-area: 1 / 3;
  justify-self: end;
  display: grid;
  place-items: center;

  @media (hover: none), (max-width: 760px) { grid-area: 1 / 4; justify-self: center; }
}

.more {
  display: none;
  width: 28px;
  height: 40px;
  place-items: center;
  color: var(--muted);

  svg { margin: 0; }

  @media (hover: none), (max-width: 760px) { display: grid; }
}
</style>
