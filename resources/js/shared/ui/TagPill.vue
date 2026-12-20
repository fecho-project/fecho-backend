<script setup>
defineProps({
  name: { type: String, required: true },
  color: { type: String, required: true },
})
</script>

<template>
  <span
    class="pill"
    :style="{ color, borderColor: color + '55', background: color + '1c' }"
  >
    {{ name }}
  </span>
</template>

<style scoped lang="scss">
.pill {
  display: inline-flex;
  align-items: center;
  height: 24px;
  max-width: 100%;
  padding: 0 10px;
  border: 1px solid;
  border-radius: 7px;
  font-size: 11.5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style>
