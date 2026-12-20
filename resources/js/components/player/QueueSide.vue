<script setup>
import { computed } from 'vue'
import BaseButton from '@/shared/ui/BaseButton.vue'
import Icon from '@/shared/ui/Icon.vue'
import { plural, TRACKS } from '@/shared/lib/format'
import { usePlayerStore } from '@/stores/player'
import { t } from '@/i18n'

const player = usePlayerStore()

const totalSeconds = computed(() => player.queue
  .reduce((sum, id) => sum + (player.trackById(id)?.duration ?? 0), 0))

const total = computed(() => {
  const h = Math.floor(totalSeconds.value / 3600)
  const m = Math.round((totalSeconds.value % 3600) / 60)
  return h ? t('queue.hours', { h, m }) : t('queue.minutes', { m })
})
</script>

<template>
  <p class="label">{{ t('queue.title') }}</p>

  <p class="info">
    <template v-if="player.queue.length">
      {{ plural(player.queue.length, TRACKS) }} · {{ total }}
      <i v-if="player.label">{{ t('queue.fromLabel', { label: player.label }) }}</i>
</template>
    <template v-else>
{{ t('queue.none') }}
</template>
  </p>

  <hr class="sep">

  <BaseButton class="wide" :disabled="player.queue.length < 2" @click="player.shuffle()">
    <Icon name="shuffle" />
    {{ t('queue.shuffleShort') }}
  </BaseButton>
  <p class="note">{{ t('queue.shuffleNote') }}</p>

  <BaseButton class="wide gap" :disabled="player.queue.length < 2" @click="player.clear()">
    <Icon name="list-x" />
    {{ t('queue.clearShort') }}
  </BaseButton>
  <p class="note">{{ t('queue.clearNote') }}</p>
</template>

<style scoped lang="scss">
.label {
  margin: 0 0 9px;
  font-size: 11.5px;
  color: var(--muted);
}

.info {
  margin: 0;
  font-size: 12.5px;
  color: var(--dim);

  i {
    display: block;
    margin-top: 3px;
    font-style: normal;
    font-size: 11.5px;
    color: var(--faint);
  }
}

.sep {
  border: 0;
  border-top: 1px solid var(--line-soft);
  margin: 16px 0;
}

.wide {
  width: 100%;

  &.gap { margin-top: 14px; }
}

.note {
  margin: 8px 0 0;
  font-size: 11.5px;
  line-height: 1.55;
  color: var(--faint);
}
</style>
