<script setup>
defineProps({
  variant: { type: String, default: 'default' },
})
</script>

<template>
  <button class="btn" :class="variant">
    <slot />
  </button>
</template>

<style scoped lang="scss">
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 34px;
  padding: 0 15px;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  color: var(--dim);
  font-size: 12.5px;
  white-space: nowrap;
  transition: background-color .12s, color .12s;

  :deep(svg) {
    width: 14px;
    height: 14px;
    margin: 0;
    flex: none;
    stroke-width: 1.8;
  }

  &:hover {
    color: var(--text);
    background: var(--control);
  }

  &.primary {
    background: var(--accent-glass);
    border-color: transparent;
    color: var(--on-accent);

    &:hover { background: var(--accent-hover); }
  }

  &.danger {
    background: var(--warn);
    border-color: transparent;
    color: #1a1010;

    &:hover { background: #e99a9a; }
  }

  &:disabled {
    opacity: .5;
    cursor: default;
  }
}
</style>
