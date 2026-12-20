<script setup>
import PlaylistCover from '@/components/playlist/PlaylistCover.vue'
import Icon from '@/shared/ui/Icon.vue'
import { t } from '@/i18n'

defineProps({
  kind: { type: String, required: true },
  item: { type: Object, required: true },
  compact: { type: Boolean, default: false },
})

const emit = defineEmits(['open', 'menu'])
</script>

<template>
  <div class="tile" :class="{ compact }" @contextmenu.prevent="emit('menu', $event)">
    <button class="open" @click="emit('open')">
      <PlaylistCover :kind="kind" :cover-id="item.coverId" :size="compact ? 128 : 512" />
      <b>{{ item.name }}</b>
    </button>

    <button class="more" :title="t('common.actions')" :aria-label="t('common.actionsFor', { name: item.name })" @click="emit('menu', $event)">
      <Icon name="ellipsis-vertical" />
    </button>
  </div>
</template>

<style scoped lang="scss">
.tile {
  position: relative;
  min-width: 0;
}

.open {
  display: block;
  width: 100%;
  min-width: 0;
  text-align: left;

  .cover {
    margin-bottom: 10px;
    transition: transform .18s var(--ease-out), border-color .18s;
  }

  &:hover .cover {
    transform: translateY(-2px);
    border-color: var(--line-light);
  }

  b {
    display: block;
    font-weight: 400;
    font-size: 12.5px;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}

.more {
  position: absolute;
  top: 7px;
  right: 7px;
  width: 26px;
  height: 26px;
  display: grid;
  place-items: center;
  border-radius: 8px;
  background: rgba(8, 8, 10, .72);
  color: #c9c9d1;
  opacity: 0;
  transition: opacity .12s;

  svg {
    width: 14px;
    height: 14px;
    margin: 0;
  }
}

.tile:hover .more,
.tile:focus-within .more,
.more:focus-visible {
  opacity: 1;
}

.compact {
  display: flex;
  align-items: center;
  min-height: 58px;
  padding: 0 8px;
  border-radius: 9px;

  &:hover { background: var(--control); }

  .open {
    display: flex;
    align-items: center;
    gap: 13px;
    flex: 1;
    min-height: 58px;

    .cover {
      width: 44px;
      height: 44px;
      flex: none;
      margin: 0;
      border-radius: 7px;
    }

    &:hover .cover { transform: none; }

    b { font-size: 14px; }
  }

  .more {
    position: static;
    flex: none;
    margin-left: 10px;
    background: transparent;
    color: var(--muted);
    opacity: 1;

    &:hover { color: var(--text); }
  }
}
</style>
