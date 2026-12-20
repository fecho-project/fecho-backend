<script setup>
import { onMounted, onUnmounted } from 'vue'

defineProps({
  title: { type: String, required: true },
})

const emit = defineEmits(['close'])

let pressedOnBackdrop = false

function onBackdropDown(event) {
  pressedOnBackdrop = event.target === event.currentTarget
}

function onBackdropClick(event) {
  if (pressedOnBackdrop && event.target === event.currentTarget) {
    emit('close')
  }
  pressedOnBackdrop = false
}

function onKey(event) {
  if (event.key === 'Escape') emit('close')
}

onMounted(() => window.addEventListener('keydown', onKey))
onUnmounted(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <Teleport to="body">
    <div class="backdrop" @pointerdown="onBackdropDown" @click="onBackdropClick">
      <div class="modal">
        <header class="head">
          <h2>{{ title }}</h2>
          <button class="close" @click="emit('close')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
              <path d="M18 6 6 18M6 6l12 12" />
            </svg>
          </button>
        </header>

        <div class="content">
          <slot />
        </div>

        <footer class="foot">
          <slot name="footer" />
        </footer>
      </div>
    </div>
  </Teleport>
</template>

<style scoped lang="scss">
@keyframes backdrop-in {
  from { background-color: transparent; }
}

@keyframes modal-in {
  from {
    opacity: 0;
    transform: translateY(6px) scale(.96);
  }
}

.backdrop {
  position: fixed;
  inset: 0;
  z-index: 70;
  padding: 24px;
  background: var(--backdrop);
  display: flex;
  align-items: center;
  justify-content: center;
  animation: backdrop-in .22s ease-out;
}

.modal {
  width: 100%;
  max-width: 440px;
  max-height: 84vh;
  display: flex;
  flex-direction: column;
  background: var(--glass);
  backdrop-filter: var(--glass-blur);
  -webkit-backdrop-filter: var(--glass-blur);
  border: 1px solid var(--line);
  border-radius: 14px;
  box-shadow: 0 26px 60px var(--shadow);
  animation: modal-in .22s var(--ease-out);
}

.head {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 18px 20px 14px;

  h2 {
    margin: 0;
    font-size: 15px;
    font-weight: 500;
  }
}

.close {
  margin-left: auto;
  width: 28px;
  height: 28px;
  display: grid;
  place-items: center;
  border-radius: 7px;
  color: var(--muted);
  transition: background-color .12s, color .12s;

  svg { width: 15px; height: 15px; }

  &:hover {
    background: var(--control);
    color: var(--text);
  }
}

.content {
  padding: 0 20px;
  overflow: auto;
}

.foot {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding: 18px 20px;
}

@media (max-width: 760px) {
  @keyframes sheet-in {
    from { transform: translateY(40px); opacity: 0; }
  }

  .backdrop {
    padding: 0;
    align-items: flex-end;
  }

  .modal {
    max-width: none;
    max-height: 92dvh;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
    padding-bottom: env(safe-area-inset-bottom);
    animation: sheet-in .24s var(--ease-out);
  }

  .head { padding: 16px 16px 12px; }
  .content { padding: 0 16px; }
  .foot { padding: 14px 16px; }
}
</style>
