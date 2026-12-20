<script setup>
    import { formatTime } from '@/shared/lib/format'
    import Icon from '@/shared/ui/Icon.vue'
    import CoverImage from '@/shared/ui/CoverImage.vue'
    import { t } from '@/i18n'

    defineProps({
        track: { type: Object, required: true },
        current: { type: Boolean, required: false },
        playing: { type: Boolean, required: false },
        selected: { type: Boolean, required: false },
        selecting: { type: Boolean, required: false },
    })

    const emit = defineEmits(['play', 'menu', 'select'])
</script>

<template>
    <div
        class="row"
        :class="{ current, selected, selecting }"
        @click="emit('select', $event)"
        @contextmenu.prevent="emit('menu', $event)"
    >
        <span v-if="selecting" class="check" :class="{ on: selected }">
            <Icon v-if="selected" name="check" :size="12" stroke-width="3" />
        </span>
        <button class="cover" :class="{ has: track.coverId }" @click.stop="emit('play', track.id)">
            <CoverImage :id="track.coverId" />
            <span class="icon" :class="{ shown: !track.coverId || current }">
                <svg v-if="current && playing" viewBox="0 0 24 24" fill="currentColor">
                    <rect x="6" y="4.5" width="4" height="15" />
                    <rect x="14" y="4.5" width="4" height="15" />
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="currentColor">
                    <path d="M7 4.5v15l13-7.5z" />
                </svg>
            </span>
        </button>

        <div class="meta">
            <b>
                {{ track.name }}
                <span
                    v-if="track.status === 'pending'"
                    class="pending"
                    :title="t('list.pending')"
                >
                    <Icon name="cloud-download" :size="13" stroke-width="1.9" />
                </span>
            </b>
            <i>{{ track.author }}</i>
        </div>

        <span class="time">{{ formatTime(track.duration) }}</span>

        <button v-if="!selecting" class="more" :title="t('common.more')" @click.stop="emit('menu', $event)">
            <Icon name="ellipsis-vertical" :size="16" stroke-width="1.8" />
        </button>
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

  &:hover { background: var(--row-hover); }

  &.selecting {
    grid-template-columns: 18px 44px minmax(0, 1fr) 46px;
    cursor: pointer;
  }

  &.selected {
    background: var(--raise-2);
    border-color: var(--accent-line);
  }

  &.current {
    background: var(--accent-soft);
    border-color: var(--accent-line);

    .meta b { color: var(--accent-text); }
  }

  @media (hover: none), (max-width: 760px) {
    &:not(.selecting) { grid-template-columns: 44px minmax(0, 1fr) auto 28px; gap: 10px; padding-right: 0; }
    &:hover:not(.selected):not(.current) { background: none; }
  }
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
    border: 1px solid var(--line-light);

    .icon { opacity: 1; }
  }
}

.check {
  width: 18px;
  height: 18px;
  display: grid;
  place-items: center;
  border: 1px solid var(--check-line);
  border-radius: 5px;
  color: var(--on-accent);
  transition: background-color .1s, border-color .1s;

  svg { margin: 0; }

  &.on {
    background: var(--accent);
    border-color: var(--accent);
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

  b {
    display: block;
    font-weight: 400;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .pending {
    margin-left: 6px;
    color: var(--accent);
    animation: pulse 1.6s ease-in-out infinite;

    svg { margin: 0 0 2px; }
  }

  i {
    display: block;
    margin-top: 3px;
    font-style: normal;
    font-size: 12.5px;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}

.time {
  font-size: 12.5px;
  color: var(--muted);
  text-align: right;
  font-variant-numeric: tabular-nums;
  padding-right: 10px;
}

@keyframes pulse {
  50% { opacity: .45; }
}
</style>
