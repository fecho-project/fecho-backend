<script setup>
import { ref, computed, watch } from 'vue'
import BaseMenu from '@/shared/ui/BaseMenu.vue'
import MenuItem from '@/shared/ui/MenuItem.vue'
import { t } from '@/i18n'

const MIN_LIST_WIDTH = 180

const props = defineProps({
  modelValue: { type: [String, Number], default: null },
  options: { type: Array, required: true },
  placeholder: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

const menu = ref(null)
watch(() => props.disabled, (disabled) => {
  if (disabled) menu.value = null
})

const selected = computed(() => props.options.find((o) => o.value === props.modelValue))

function toggle(event) {
  if (props.disabled) return
  if (menu.value) {
    menu.value = null
    return
  }

  const rect = event.currentTarget.getBoundingClientRect()

  menu.value = {
    x: rect.left,
    y: rect.bottom + 6,
    width: Math.max(rect.width, MIN_LIST_WIDTH),
  }
}

function pick(value) {
  if (props.disabled) return
  emit('update:modelValue', value)
  menu.value = null
}
</script>

<template>
  <div class="wrap">
    <button type="button" class="select" :class="{ open: menu }" :disabled="disabled" @pointerdown.stop @click="toggle">
      <span v-if="selected" class="value">{{ selected.label }}</span>
      <span v-else class="placeholder">{{ placeholder || t('common.pick') }}</span>

      <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor"
           stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m6 9 6 6 6-6" />
      </svg>
    </button>

    <BaseMenu
      v-if="menu"
      :x="menu.x"
      :y="menu.y"
      :width="menu.width"
      @close="menu = null"
    >
      <MenuItem v-for="option in options" :key="option.value" @click="pick(option.value)">
        <template #icon>
          <svg v-if="option.value === modelValue" class="check" viewBox="0 0 24 24"
               fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="m4 12 5 5L20 6" />
          </svg>
</template>
        {{ option.label }}
      </MenuItem>
    </BaseMenu>
  </div>
</template>

<style scoped lang="scss">
.select {
  width: 100%;
  height: 36px;
  padding: 0 12px;
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--control);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  font-size: 12.5px;
  text-align: left;
  transition: border-color .12s;

  &:hover { border-color: var(--hover-line); }
  &.open { border-color: var(--accent-line); }
  &:disabled { opacity: .5; cursor: default; }
}

.value {
  min-width: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.placeholder { color: var(--faint); }

.chevron {
  width: 14px;
  height: 14px;
  margin-left: auto;
  flex: none;
  opacity: .6;
  transition: transform .18s var(--ease-out);
}

.select.open .chevron {
  transform: rotate(180deg);
}

.check { color: var(--accent); }
</style>
