<script setup>
import { useRoute } from 'vue-router'
import Icon from '@/shared/ui/Icon.vue'
import { useUploadsStore } from '@/stores/uploads'
import { t } from '@/i18n'

const route = useRoute()
const uploads = useUploadsStore()

</script>

<template>
  <p class="label">{{ t('add.source') }}</p>

  <nav class="sub">
    <RouterLink :to="{ name: 'add-search' }">
      <Icon name="globe" :size="15" stroke-width="1.7" />
      {{ t('add.search') }}
    </RouterLink>

    <RouterLink :to="{ name: 'add-files' }">
      <Icon name="upload" :size="15" stroke-width="1.7" />
      {{ t('add.files') }}
    </RouterLink>
  </nav>

  <template v-if="route.name === 'add-files' && uploads.waitingCount">
    <hr class="sep">

    <p class="info">
      {{ t('add.waiting') }}
      <b>{{ uploads.waitingCount }}</b>
    </p>
</template>
</template>

<style scoped lang="scss">
.label {
  margin: 0 0 9px;
  font-size: 11.5px;
  color: var(--muted);
}

.sub {
  display: flex;
  flex-direction: column;
  gap: 3px;

  a {
    height: 36px;
    padding: 0 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    border-radius: var(--radius);
    color: var(--dim);
    text-decoration: none;
    font-size: 12.5px;

    svg {
      flex: none;
      margin: 0;
      opacity: .85;
    }

    &:hover {
      background: var(--control);
      color: var(--text);
    }

    &.router-link-active {
      background: var(--accent-soft);
      color: var(--accent);

      svg { opacity: 1; }
    }
  }
}

.sep {
  border: 0;
  border-top: 1px solid var(--line-soft);
  margin: 20px 0 12px;
}

.info {
  margin: 0 0 12px;
  font-size: 12.5px;
  color: var(--muted);

  b {
    display: block;
    margin-top: 3px;
    font-weight: 400;
    color: var(--dim);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
}
</style>
