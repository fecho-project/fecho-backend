<script setup>
defineProps({
  danger: { type: Boolean, default: false },
})
</script>

<template>
  <button class="item" :class="{ danger }">
    <span class="icon"><slot name="icon" /></span>
    <span class="text"><slot /></span>
  </button>
</template>

<style scoped lang="scss">
.item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  height: 34px;
  padding: 0 10px;
  border-radius: 7px;
  color: var(--dim);
  font-size: 12.5px;
  text-align: left;
  transition: background-color .1s, color .1s;

  &:hover {
    background: var(--raise-2);
    color: var(--text);
  }

  &.danger:hover { color: var(--warn); }
}

.icon {
  display: grid;
  place-items: center;
  flex: none;
  width: 14px;
  height: 14px;
  opacity: .8;

  :deep(svg) {
    width: 14px;
    height: 14px;
    margin: 0;
    stroke-width: 1.7;
  }
}

.text {
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
