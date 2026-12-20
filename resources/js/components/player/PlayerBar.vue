<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import BaseSlider from '@/shared/ui/BaseSlider.vue'
import Icon from '@/shared/ui/Icon.vue'
import CoverImage from '@/shared/ui/CoverImage.vue'
import EffectsPanel from '@/components/player/EffectsPanel.vue'
import { useEffectsStore, PRESETS } from '@/stores/effects'
import { formatTime } from '@/shared/lib/format'
import { usePlayerStore } from '@/stores/player'
import { useRoute } from 'vue-router'
import { t } from '@/i18n'

const player = usePlayerStore()
const route = useRoute()
const effects = useEffectsStore()

const effectsOpen = ref(false)

const effectsActive = computed(() => {
  const s = effects.settings
  return s.enabled && (
    s.eq.some((g, i) => g !== PRESETS.flat.eq[i])
    || s.bass || s.reverb || s.pitch || s.speed !== 1
  )
})

const total = computed(() => player.duration || player.current?.duration || 0)

const scrub = ref(null)

const progress = computed(() => (total.value ? player.position / total.value : 0))

const shownTime = computed(() =>
  scrub.value !== null ? scrub.value * total.value : player.position,
)

function onScrub(value) {
  scrub.value = value
}

function onSeek(value) {
  if (total.value) player.seek(value * total.value)
  scrub.value = null
}

const repeatTitle = computed(() => {
  if (player.repeat === 'all') return t('player.repeatAll')
  if (player.repeat === 'one') return t('player.repeatOne')
  return t('player.repeatOff')
})

let beforeMute = 0.7

const volumeIcon = computed(() => {
  if (player.volume === 0) return 'volume-x'
  if (player.volume === 1) return 'volume-2'
  return 'volume-1'
})

function toggleMute() {
  if (player.volume > 0) {
    beforeMute = player.volume
    player.volume = 0
  } else {
    player.volume = beforeMute || 0.7
  }
}

function onKey(event) {
  const tag = event.target.tagName
  if (tag === 'INPUT' || tag === 'TEXTAREA' || event.target.isContentEditable) return
  if (!player.current) return

  if (event.code === 'Space') {
    event.preventDefault()
    player.toggle()
    return
  }

  if (event.key === 'ArrowRight') {
    event.preventDefault()
    if (event.ctrlKey) player.next()
    else player.seek(Math.min(total.value, player.position + 5))
    return
  }

  if (event.key === 'ArrowLeft') {
    event.preventDefault()
    if (event.ctrlKey) player.prev()
    else player.seek(Math.max(0, player.position - 5))
  }
}

onMounted(() => window.addEventListener('keydown', onKey))
onUnmounted(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <div class="bar">
    <div class="art">
      <Icon name="music" :size="18" stroke-width="1.6" />
      <CoverImage
        :id="player.current?.preview ? null : player.current?.coverId"
        :src="player.current?.preview ? player.current?.cover : null"
      />
    </div>

    <div class="now">
      <b>{{ player.current?.name ?? t('player.nothing') }}</b>
      <i>{{ player.current ? (player.current.author ?? '—') : t('player.pickTrack') }}</i>
    </div>

    <div class="group transport">
      <button @click="player.prev()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 20 9 12l10-8z" /><path d="M5 19V5" />
        </svg>
      </button>

      <button class="main" @click="player.toggle()">
        <svg v-if="player.playing" viewBox="0 0 24 24" fill="currentColor">
          <rect x="6" y="4.5" width="4" height="15" /><rect x="14" y="4.5" width="4" height="15" />
        </svg>
        <svg v-else viewBox="0 0 24 24" fill="currentColor">
          <path d="M7 4.5v15l13-7.5z" />
        </svg>
      </button>

      <button @click="player.next()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="m5 4 10 8-10 8z" /><path d="M19 5v14" />
        </svg>
      </button>
    </div>

    <div class="seek">
      <span class="time">{{ formatTime(shownTime) }}</span>

      <BaseSlider
        class="progress"
        :model-value="progress"
        @update:model-value="onScrub"
        @commit="onSeek"
      />

      <span class="time end">{{ formatTime(total) }}</span>
    </div>

    <div class="group tools">
      <RouterLink
        class="queue-link"
        :class="{ on: route.name === 'queue' }"
        :to="{ name: 'queue' }"
        :title="t('player.queue')"
      >
        <Icon name="list-ordered" />
      </RouterLink>

      <button
        :class="{ on: player.repeat !== 'off' }"
        :title="repeatTitle"
        @click="player.cycleRepeat()"
      >
        <Icon :name="player.repeat === 'one' ? 'repeat-1' : 'repeat'" />
      </button>

      <div class="effects">
        <button
          data-effects-toggle
          :class="{ on: effectsOpen || effectsActive }"
          :title="t('player.effects')"
          @click="effectsOpen = !effectsOpen"
        >
          <Icon name="sliders-horizontal" />
        </button>
        <EffectsPanel v-if="effectsOpen" @close="effectsOpen = false" />
      </div>
    </div>

    <div class="group volume">
      <button :title="t('player.volume')" @click="toggleMute">
        <Icon :name="volumeIcon" />
      </button>

      <BaseSlider v-model="player.volume" class="volume-slider" />
    </div>
  </div>
</template>

<style scoped lang="scss">
.bar::before {
  content: '';
  position: absolute;
  top: 0;
  left: -30px;
  right: -30px;
  height: 2px;
  background: linear-gradient(90deg, transparent, var(--divider) 30px, var(--divider) calc(100% - 30px), transparent);
  pointer-events: none;
}

.bar {
  height: 74px;
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 0 14px;
  position: relative;
}

.art {
  position: relative;
  overflow: hidden;
  width: 44px;
  height: 44px;
  flex: none;
  display: grid;
  place-items: center;
  border: 1px solid var(--line);
  border-radius: 7px;
  background: var(--raise-2);
  color: var(--faint);

  svg { margin: 0; }
}

.now {
  width: 170px;
  flex: none;
  min-width: 0;

  b {
    display: block;
    font-weight: 400;
    font-size: 12.5px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  i {
    display: block;
    margin-top: 3px;
    font-style: normal;
    font-size: 11.5px;
    color: var(--muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}

.group {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: none;

  button, .queue-link {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 9px;
    color: var(--dim);

    svg {
      width: 18px;
      height: 18px;
      margin: 0;
      stroke-width: 1.8;
    }

    &:hover {
      background: var(--control);
      color: var(--text);
    }

    &.on {
      color: var(--accent);
    }

    &.main {
      color: var(--text);

      svg { width: 23px; height: 23px; }
    }
  }
}

.seek {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.progress { flex: 1; }

.time {
  width: 34px;
  flex: none;
  font-size: 11.5px;
  color: var(--muted);
  font-variant-numeric: tabular-nums;

  &.end { text-align: right; }
}

.effects { position: relative; }

.volume-slider {
  width: 90px;
  margin-left: 4px;
}

@media (max-width: 760px) {
  .bar {
    height: auto;
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr) auto auto;
    grid-template-areas:
      'seek seek seek seek'
      'art now play tools';
    gap: 4px 10px;
    padding: 6px 8px 8px 12px;
    border-top: 2px solid var(--divider);

    &::before { display: none; }
  }

  .art { grid-area: art; width: 40px; height: 40px; }
  .now { grid-area: now; width: auto; }

  .seek {
    grid-area: seek;
    gap: 8px;
  }

  .time { font-size: 10.5px; width: 30px; }

  .group {
    gap: 0;

    button, .queue-link { width: 36px; height: 40px; }

    &.transport { grid-area: play; }
    &.tools { grid-area: tools; }
    &.volume { display: none; }
  }

  .queue-link { display: none !important; }

  .effects { position: static; }
}
</style>
