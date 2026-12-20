import { defineStore } from 'pinia'
import { reactive, watch } from 'vue'
import { audioGraph } from '@/shared/audio/graph'

const STORAGE_KEY = 'fecho.effects'

export const BANDS = [32, 64, 125, 250, 500, 1000, 2000, 4000, 8000, 16000]

export const PRESETS = {
  flat:       { eq: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0] },
  bass:       { eq: [6, 5, 4, 2, 0, 0, 0, 0, 0, 0] },
  vocal:      { eq: [-2, -1, 0, 2, 4, 4, 3, 1, 0, -1] },
  rock:       { eq: [4, 3, 2, 0, -1, 0, 2, 3, 4, 4] },
  electronic: { eq: [5, 4, 1, 0, -2, 1, 1, 2, 4, 5] },
  classical:  { eq: [3, 2, 1, 0, 0, 0, -1, -1, 2, 3] },
  treble:     { eq: [0, 0, 0, 0, 0, 1, 3, 5, 6, 7] },
  loud:       { eq: [4, 3, 1, 0, -1, -1, 0, 1, 3, 4] },
}

function defaults() {
  return {
    enabled: true,
    preset: 'flat',
    eq: [...PRESETS.flat.eq],
    bass: 0,
    reverb: 0,
    room: 2.5,
    pitch: 0,
    speed: 1,
  }
}

function load() {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY))
    if (saved && Array.isArray(saved.eq) && saved.eq.length === BANDS.length) return { ...defaults(), ...saved }
  } catch {
  }
  return defaults()
}

export const useEffectsStore = defineStore('effects', () => {
  const settings = reactive(load())

  let audio = null
  let nodes = null
  let pitchReady = false
  let builtRoom = null

  function attach(element) {
    audio = element
    if (nodes) return apply()

    const { ctx } = audioGraph(audio)

    const filters = BANDS.map((frequency, i) => {
      const f = ctx.createBiquadFilter()
      f.type = i === 0 ? 'lowshelf' : i === BANDS.length - 1 ? 'highshelf' : 'peaking'
      f.frequency.value = frequency
      f.Q.value = 1.1
      return f
    })

    const bass = ctx.createBiquadFilter()
    bass.type = 'lowshelf'
    bass.frequency.value = 100

    const pre = ctx.createGain()
    const dry = ctx.createGain()
    const wet = ctx.createGain()
    const convolver = ctx.createConvolver()

    const limiter = ctx.createDynamicsCompressor()
    limiter.threshold.value = -2
    limiter.knee.value = 0
    limiter.ratio.value = 20
    limiter.attack.value = 0.003
    limiter.release.value = 0.2

    filters.reduce((prev, f) => (prev.connect(f), f))
    filters.at(-1).connect(bass)
    pre.connect(dry)
    pre.connect(convolver)
    convolver.connect(wet)
    dry.connect(limiter)
    wet.connect(limiter)

    nodes = { ctx, filters, bass, pre, dry, wet, convolver, limiter, pitch: null }

    ctx.audioWorklet
      .addModule('/worklets/pitch-shifter.js')
      .then(() => {
        nodes.pitch = new AudioWorkletNode(ctx, 'pitch-shifter', { outputChannelCount: [2] })
        pitchReady = true
        apply()
      })
      .catch(() => { pitchReady = false })

    apply()
  }

  function impulse(ctx, seconds) {
    const length = Math.floor(ctx.sampleRate * seconds)
    const buffer = ctx.createBuffer(2, length, ctx.sampleRate)
    for (let ch = 0; ch < 2; ch++) {
      const data = buffer.getChannelData(ch)
      for (let i = 0; i < length; i++) {
        data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / length, 3)
      }
    }
    return buffer
  }

  function apply() {
    if (!audio || !nodes) return

    const { ctx, filters, bass, pre, dry, wet, convolver, limiter, pitch } = nodes
    const { input, output } = audioGraph(audio)
    const on = settings.enabled

    input.disconnect()
    limiter.disconnect()
    bass.disconnect()
    pitch?.disconnect()

    if (on) {
      input.connect(filters[0])
      limiter.connect(output)

      if (pitch && pitchReady && settings.pitch !== 0) {
        bass.connect(pitch)
        pitch.connect(pre)
      } else {
        bass.connect(pre)
      }
    } else {
      input.connect(output)
    }

    const now = ctx.currentTime
    filters.forEach((f, i) => f.gain.setTargetAtTime(settings.eq[i], now, 0.02))
    bass.gain.setTargetAtTime(settings.bass, now, 0.02)

    if (pitch) pitch.parameters.get('ratio').setTargetAtTime(2 ** (settings.pitch / 12), now, 0.02)

    if (builtRoom !== settings.room) {
      convolver.buffer = impulse(ctx, settings.room)
      builtRoom = settings.room
    }
    wet.gain.setTargetAtTime(settings.reverb * 0.9, now, 0.05)
    dry.gain.setTargetAtTime(1 - settings.reverb * 0.35, now, 0.05)

    const speed = on ? settings.speed : 1
    audio.preservesPitch = true
    audio.defaultPlaybackRate = speed
    audio.playbackRate = speed
  }

  function setPreset(key) {
    settings.preset = key
    settings.eq = [...PRESETS[key].eq]
  }

  function setBand(i, gain) {
    const eq = [...settings.eq]
    eq[i] = gain
    settings.eq = eq
    settings.preset = Object.keys(PRESETS).find((k) => PRESETS[k].eq.every((g, j) => g === eq[j])) ?? 'custom'
  }

  function reset() {
    Object.assign(settings, defaults())
  }

  watch(settings, () => {
    apply()
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(settings))
    } catch {
    }
  }, { deep: true })

  return { settings, attach, setPreset, setBand, reset }
})
