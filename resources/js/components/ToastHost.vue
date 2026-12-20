<script setup>
import Icon from '@/shared/ui/Icon.vue'
import { useNotifyStore } from '@/stores/notify'

const notify = useNotifyStore()

const ICONS = {
  info: 'loader-circle',
  success: 'check',
  error: 'circle-alert',
}
</script>

<template>
  <Teleport to="body">
    <TransitionGroup tag="div" name="toast" class="toasts">
      <div
        v-for="item in notify.items"
        :key="item.id"
        class="toast"
        :class="item.kind"
        @click="notify.dismiss(item.id)"
      >
        <Icon :name="ICONS[item.kind]" :size="15" stroke-width="2" :class="{ spin: item.kind === 'info' }" />
        <span>{{ item.text }}</span>
      </div>
    </TransitionGroup>
  </Teleport>
</template>

<style scoped lang="scss">
.toasts {
  position: fixed;
  right: 22px;
  bottom: 96px;
  z-index: 80;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 8px;
  pointer-events: none;
}

.toast {
  max-width: 340px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  background: var(--glass);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  border: 1px solid var(--line);
  border-radius: 10px;
  box-shadow: 0 14px 34px var(--shadow);
  font-size: 12.5px;
  line-height: 1.4;
  color: var(--text);
  pointer-events: auto;
  cursor: pointer;

  svg {
    flex: none;
    margin: 0;
    color: var(--accent);
  }

  &.success svg { color: #6fcf97; }
  &.error svg { color: var(--warn); }
}

.spin { animation: spin 1.1s linear infinite; }

@keyframes spin {
  to { transform: rotate(360deg); }
}

.toast-enter-active,
.toast-leave-active {
  transition: opacity .18s, transform .18s var(--ease-out);
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateY(6px);
}
</style>
