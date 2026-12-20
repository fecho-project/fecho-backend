<script setup>
defineProps({
  text: { type: String, default: 'fecho' },
})
</script>

<template>
  <div class="logo" :aria-label="text">
    <span class="echo far" aria-hidden="true">{{ text }}</span>
    <span class="echo near" aria-hidden="true">{{ text }}</span>
    <span class="word">{{ text }}</span>
  </div>
</template>

<style scoped lang="scss">
.logo {
  position: relative;
  display: inline-grid;
  font-size: 25px;
  font-weight: 700;
  letter-spacing: -.5px;
  line-height: 1;
  white-space: nowrap;
  user-select: none;

  > span { grid-area: 1 / 1; }
}

.word {
  position: relative;
  background: linear-gradient(90deg, var(--accent), var(--logo-end));
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.echo {
  color: transparent;
  -webkit-text-stroke: 1px var(--accent);
}

.near {
  transform: translateX(4px);
  opacity: .6;
}

.far {
  transform: translateX(8px);
  opacity: .3;
}
</style>
