<script setup>
import { computed } from 'vue'
import BaseSwitch from '@/shared/ui/BaseSwitch.vue'
import BaseSlider from '@/shared/ui/BaseSlider.vue'
import BaseSelect from '@/shared/ui/BaseSelect.vue'
import { useSpectrumSettings } from './settings'
import { t } from '@/i18n'

const MAX_OPACITY = 0.6
const MAX_BLUR = 40

const PALETTES = computed(() => ['track', 'accent', 'rainbow']
  .map((value) => ({ value, label: t(`spectrum.${value}`) })))

const settings = useSpectrumSettings()

const opacitySlider = computed({
  get: () => settings.opacity / MAX_OPACITY,
  set: (value) => { settings.opacity = Math.round(value * MAX_OPACITY * 100) / 100 },
})

const blurSlider = computed({
  get: () => settings.blur / MAX_BLUR,
  set: (value) => { settings.blur = Math.round(value * MAX_BLUR) },
})
</script>

<template>
  <div class="spectrum-settings">
    <BaseSwitch v-model="settings.enabled">{{ t('spectrum.enabled') }}</BaseSwitch>

    <template v-if="settings.enabled">
      <div class="row">
        <span class="label">{{ t('spectrum.brightness') }}</span>
        <BaseSlider v-model="opacitySlider" class="slider" />
        <span class="value">{{ Math.round(settings.opacity * 100) }}%</span>
      </div>

      <div class="row">
        <span class="label">{{ t('spectrum.blur') }}</span>
        <BaseSlider v-model="blurSlider" class="slider" />
        <span class="value">{{ settings.blur }} px</span>
      </div>

      <div class="row">
        <span class="label">{{ t('common.color') }}</span>
        <BaseSelect v-model="settings.palette" :options="PALETTES" class="palette" />
      </div>

      <button class="reset" @click="settings.reset()">{{ t('spectrum.reset') }}</button>
</template>
  </div>
</template>

<style scoped lang="scss">
.row {
  display: grid;
  grid-template-columns: 80px minmax(0, 1fr) 46px;
  align-items: center;
  gap: 12px;
  margin-top: 16px;
}

.label {
  font-size: 12.5px;
  color: var(--dim);
}

.value {
  font-size: 11.5px;
  color: var(--muted);
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.palette {
  grid-column: 2 / 4;
}

.reset {
  margin-top: 14px;
  font-size: 11.5px;
  color: var(--muted);
  transition: color .12s;

  &:hover { color: var(--text); }
}

</style>
