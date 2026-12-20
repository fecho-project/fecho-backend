<script setup>
defineProps({
  modelValue: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <label class="switch">
    <span class="text"><slot /></span>

    <button
      type="button"
      role="switch"
      class="track"
      :class="{ on: modelValue }"
      :aria-checked="modelValue"
      @click="emit('update:modelValue', !modelValue)"
    >
      <span class="thumb" />
    </button>
  </label>
</template>

<style scoped lang="scss">
.switch {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
}

.text {
  flex: 1;
  font-size: 12.5px;
  color: var(--dim);
}

.track {
  position: relative;
  width: 34px;
  height: 20px;
  flex: none;
  border-radius: 10px;
  background: var(--track);
  transition: background-color .18s;

  &.on { background: var(--accent); }
}

.thumb {
  position: absolute;
  top: 3px;
  left: 3px;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: var(--thumb);
  transition: transform .18s var(--ease-out);
}

.track.on .thumb {
  transform: translateX(14px);
  background: #fff;
}
</style>
