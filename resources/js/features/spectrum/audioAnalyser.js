import { audioGraph } from '@/shared/audio/graph'

let configured = false

export function enableCors(audio) {
  if (audio.crossOrigin === 'anonymous') return

  audio.crossOrigin = 'anonymous'

  if (!audio.currentSrc) return

  const time = audio.currentTime
  const wasPlaying = !audio.paused

  audio.addEventListener('loadedmetadata', () => {
    audio.currentTime = time
    if (wasPlaying) audio.play().catch(() => {})
  }, { once: true })

  audio.src = audio.currentSrc
}

export function getAnalyser(audio) {
  const { analyser } = audioGraph(audio)

  if (!configured) {
    analyser.fftSize = 4096
    analyser.smoothingTimeConstant = 0.82
    configured = true
  }

  return analyser
}
