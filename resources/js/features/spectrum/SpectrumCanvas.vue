<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'
import { usePlayerStore } from '@/stores/player'
import { useSpectrumSettings } from './settings'
import { enableCors, getAnalyser } from './audioAnalyser'

const BARS = 64
const MIN_HZ = 30
const MAX_HZ = 16000
const ACCENT_HUE = 250

const player = usePlayerStore()
const settings = useSpectrumSettings()
const canvas = ref(null)

let ctx = null
let analyser = null
let data = null
let ranges = []
const heights = new Array(BARS).fill(0)
const HEADROOM = 0.8
let frame = 0

function setupAnalyser() {
  if (analyser) return

  analyser = getAnalyser(player.getAudioElement())
  data = new Uint8Array(analyser.frequencyBinCount)

  const binHz = analyser.context.sampleRate / analyser.fftSize
  ranges = []

  for (let i = 0; i < BARS; i++) {
    const fromHz = MIN_HZ * Math.pow(MAX_HZ / MIN_HZ, i / BARS)
    const toHz = MIN_HZ * Math.pow(MAX_HZ / MIN_HZ, (i + 1) / BARS)

    const from = Math.floor(fromHz / binHz)
    const to = Math.max(from + 1, Math.floor(toHz / binHz))

    ranges.push([from, to])
  }
}

function hueForTrack(id) {
  const text = String(id ?? '')
  let hue = 0

  for (let i = 0; i < text.length; i++) {
    hue = (hue * 31 + text.charCodeAt(i)) % 360
  }

  return hue
}

function colorFor(i, height, trackHue) {
  const position = i / BARS
  const light = 40 + height * 25

  if (settings.palette === 'accent') {
    return `hsl(${ACCENT_HUE + position * 30} 70% ${light}%)`
  }

  if (settings.palette === 'rainbow') {
    return `hsl(${position * 300} 80% ${light}%)`
  }

  return `hsl(${(trackHue + position * 140) % 360} 75% ${light}%)`
}

function readSpectrum() {
  analyser.getByteFrequencyData(data)

  for (let i = 0; i < BARS; i++) {
    const [from, to] = ranges[i]
    let max = 0

    for (let bin = from; bin < to; bin++) {
      if (data[bin] > max) max = data[bin]
    }

    heights[i] = max / 255
  }
}

function fadeOut() {
  for (let i = 0; i < BARS; i++) {
    heights[i] *= 0.9
  }
}

function draw() {
  const { width, height } = canvas.value

  if (player.playing && analyser) readSpectrum()
  else fadeOut()

  ctx.clearRect(0, 0, width, height)

  const trackHue = hueForTrack(player.currentId)
  const barWidth = width / BARS

  for (let i = 0; i < BARS; i++) {
    const barHeight = heights[i] * height * HEADROOM

    ctx.fillStyle = colorFor(i, heights[i], trackHue)
    ctx.fillRect(i * barWidth, height - barHeight, barWidth + 1, barHeight)
  }

  const stillVisible = heights.some((h) => h > 0.005)

  if (player.playing || stillVisible) {
    frame = requestAnimationFrame(draw)
  } else {
    frame = 0
  }
}

function startLoop() {
  if (!frame) frame = requestAnimationFrame(draw)
}

watch(() => player.playing, (isPlaying) => {
  if (isPlaying) setupAnalyser()
  startLoop()
})

onMounted(() => {
  ctx = canvas.value.getContext('2d')

  enableCors(player.getAudioElement())

  if (player.playing) {
    setupAnalyser()
    startLoop()
  }
})

onUnmounted(() => {
  cancelAnimationFrame(frame)
  frame = 0
})
</script>

<template>
  <canvas
    ref="canvas"
    class="spectrum"
    width="256"
    height="128"
    :style="{ opacity: settings.opacity, filter: `blur(${settings.blur}px)` }"
  />
</template>

<style scoped lang="scss">
@keyframes spectrum-in {
  from { opacity: 0; }
}

.spectrum {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 0;
  width: 100%;
  height: 50vh;
  pointer-events: none;
  animation: spectrum-in .6s ease-out;
}
</style>
