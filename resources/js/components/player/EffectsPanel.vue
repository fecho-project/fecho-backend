<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import BaseSwitch from '@/shared/ui/BaseSwitch.vue'
import { useEffectsStore, BANDS, PRESETS } from '@/stores/effects'
import { t } from '@/i18n'

const emit = defineEmits(['close'])

const effects = useEffectsStore()
const s = effects.settings

const panel = ref(null)

function bandLabel(hz) {
  return hz >= 1000 ? t('effects.khz', { n: hz / 1000 }) : String(hz)
}

function signed(value, unit = '') {
  const v = Math.round(value * 10) / 10
  return `${v > 0 ? '+' : ''}${v}${unit}`
}

function onPointerDown(event) {
  if (panel.value?.contains(event.target)) return
  if (event.target.closest?.('[data-effects-toggle]')) return
  emit('close')
}

function onKey(event) {
  if (event.key === 'Escape') emit('close')
}

onMounted(() => {
  window.addEventListener('pointerdown', onPointerDown)
  window.addEventListener('keydown', onKey)
})

onUnmounted(() => {
  window.removeEventListener('pointerdown', onPointerDown)
  window.removeEventListener('keydown', onKey)
})
</script>

<template>
  <div ref="panel" class="panel">
    <header class="head">
      <b>{{ t('effects.title') }}</b>
      <BaseSwitch v-model="s.enabled" class="switch">{{ t('effects.enabled') }}</BaseSwitch>
      <button class="reset" :title="t('effects.resetTitle')" @click="effects.reset()">{{ t('common.reset') }}</button>
    </header>

    <div class="body" :class="{ off: !s.enabled }">
      <div class="presets">
        <button
          v-for="(preset, key) in PRESETS"
          :key="key"
          :class="{ on: s.preset === key }"
          @click="effects.setPreset(key)"
        >
          {{ t(`effects.presets.${key}`) }}
        </button>
        <span v-if="s.preset === 'custom'" class="custom">{{ t('effects.custom') }}</span>
      </div>

      <div class="eq">
        <label v-for="(hz, i) in BANDS" :key="hz" class="band" :title="t('effects.band', { hz: bandLabel(hz), db: t('effects.db', { n: signed(s.eq[i]) }) })">
          <input
            type="range"
            min="-12"
            max="12"
            step="1"
            :value="s.eq[i]"
            @input="effects.setBand(i, Number($event.target.value))"
            @dblclick="effects.setBand(i, 0)"
          >
          <span>{{ bandLabel(hz) }}</span>
        </label>
      </div>

      <label class="row">
        <span>{{ t('effects.bass') }}</span>
        <input v-model.number="s.bass" type="range" min="0" max="12" step="1" @dblclick="s.bass = 0">
        <i>{{ t('effects.db', { n: signed(s.bass) }) }}</i>
      </label>

      <label class="row">
        <span>{{ t('effects.reverb') }}</span>
        <input v-model.number="s.reverb" type="range" min="0" max="1" step="0.05" @dblclick="s.reverb = 0">
        <i>{{ Math.round(s.reverb * 100) }}%</i>
      </label>

      <label class="row">
        <span>{{ t('effects.room') }}</span>
        <input v-model.number="s.room" type="range" min="0.5" max="6" step="0.5" @dblclick="s.room = 2.5">
        <i>{{ t('effects.seconds', { n: s.room }) }}</i>
      </label>

      <label class="row">
        <span>{{ t('effects.pitch') }}</span>
        <input v-model.number="s.pitch" type="range" min="-12" max="12" step="1" @dblclick="s.pitch = 0">
        <i>{{ signed(s.pitch) }}</i>
      </label>

      <label class="row">
        <span>{{ t('effects.speed') }}</span>
        <input v-model.number="s.speed" type="range" min="0.5" max="2" step="0.05" @dblclick="s.speed = 1">
        <i>{{ s.speed.toFixed(2) }}×</i>
      </label>

      <p class="hint">{{ t('effects.hint') }}</p>
    </div>
  </div>
</template>

<style scoped lang="scss">
@keyframes panel-in {
  from {
    opacity: 0;
    transform: translateY(6px);
  }
}

.panel {
  position: absolute;
  right: 0;
  bottom: calc(100% + 10px);
  z-index: 60;
  width: 380px;
  padding: 14px 16px 12px;
  background: var(--glass);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  border: 1px solid var(--line);
  border-radius: 14px;
  box-shadow: 0 20px 50px var(--shadow);
  animation: panel-in .16s var(--ease-out);

  @media (max-width: 760px) {
    left: 8px;
    right: 8px;
    width: auto;
    max-height: 70dvh;
    overflow: auto;
  }

  input[type='range'] {
    accent-color: var(--accent);
    cursor: pointer;
  }
}

.head {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;

  b {
    font-weight: 500;
    font-size: 13.5px;
  }
}

.switch { margin-left: auto; }

.reset {
  font-size: 12px;
  color: var(--muted);

  &:hover { color: var(--text); }
}

.body {
  transition: opacity .15s;

  &.off {
    opacity: .45;
  }
}

.presets {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-bottom: 12px;

  button, .custom {
    height: 26px;
    padding: 0 10px;
    border: 1px solid var(--line);
    border-radius: 13px;
    font-size: 11.5px;
    line-height: 24px;
    color: var(--dim);
  }

  button:hover { color: var(--text); background: var(--control); }

  .on, .custom {
    background: var(--accent-soft);
    border-color: var(--accent-line);
    color: var(--accent-text);
  }
}

.eq {
  display: grid;
  grid-template-columns: repeat(10, 1fr);
  margin: 0 -4px 10px;
  padding: 8px 0 6px;
  border: 1px solid var(--line-soft);
  border-radius: 10px;
  background: var(--control);
}

.band {
  display: grid;
  justify-items: center;
  gap: 6px;

  input {
    writing-mode: vertical-lr;
    direction: rtl;
    width: 18px;
    height: 104px;
    margin: 0;
  }

  span {
    font-size: 10px;
    color: var(--muted);
    font-variant-numeric: tabular-nums;
  }
}

.row {
  display: grid;
  grid-template-columns: 88px minmax(0, 1fr) 54px;
  align-items: center;
  gap: 10px;
  height: 30px;

  span {
    font-size: 12px;
    color: var(--dim);
  }

  input { width: 100%; margin: 0; }

  i {
    font-style: normal;
    font-size: 11.5px;
    color: var(--muted);
    text-align: right;
    font-variant-numeric: tabular-nums;
  }
}

.hint {
  margin: 8px 0 0;
  font-size: 11px;
  color: var(--faint);
}
</style>
