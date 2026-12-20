<script setup>
import Icon from '@/shared/ui/Icon.vue'
import CoverImage from '@/shared/ui/CoverImage.vue'

defineProps({
  kind: { type: String, required: true },
  coverId: { type: String, default: null },
  size: { type: Number, default: 512 },
})

const ICONS = {
  default: 'heart',
  folder: 'folder',
  playlist: 'list-music',
}
</script>

<template>
  <div class="cover" :class="[kind, { has: coverId && kind !== 'default' }]">
    <Icon class="center" :name="ICONS[kind]" />
    <CoverImage v-if="kind !== 'default'" :id="coverId" :size="size" />
  </div>
</template>

<style scoped lang="scss">
.cover {
  position: relative;
  display: grid;
  place-items: center;
  overflow: hidden;
  aspect-ratio: 1;
  border: 1px solid transparent;
  border-radius: 9px;
  background: center / cover;

  &.default {
    background-image: linear-gradient(150deg, var(--accent), color-mix(in srgb, var(--accent) 65%, black));
    color: #fff;
  }

  &.folder {
    background-image: linear-gradient(150deg, color-mix(in srgb, var(--accent) 70%, #666), color-mix(in srgb, var(--accent) 45%, #222));
    color: #e9e6ff;
  }

  &.playlist {
    background-color: var(--raise-2);
    border-color: var(--line);
    color: var(--muted);
  }

  &.has { border-color: transparent; }
}

.center {
  width: 38%;
  height: 38%;
  margin: 0;
  stroke-width: 1.5;
}

.default .center {
  fill: currentColor;
}
</style>
