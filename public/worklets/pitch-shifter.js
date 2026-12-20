class PitchShifter extends AudioWorkletProcessor {
  static get parameterDescriptors() {
    return [{ name: 'ratio', defaultValue: 1, minValue: 0.25, maxValue: 4 }]
  }

  constructor() {
    super()
    this.window = Math.floor(sampleRate * 0.06)
    this.length = this.window * 2 + 4
    this.buffers = []
    this.write = 0
    this.phase = 0
  }

  read(buffer, delay) {
    let pos = this.write - delay
    while (pos < 0) pos += this.length
    const i = Math.floor(pos)
    const frac = pos - i
    const a = buffer[i % this.length]
    const b = buffer[(i + 1) % this.length]
    return a + (b - a) * frac
  }

  process(inputs, outputs, parameters) {
    const input = inputs[0]
    const output = outputs[0]
    if (!input.length) return true

    const ratio = parameters.ratio[0]
    const step = (1 - ratio) / this.window

    while (this.buffers.length < input.length) this.buffers.push(new Float32Array(this.length))

    const frames = input[0].length
    for (let n = 0; n < frames; n++) {
      this.phase += step
      if (this.phase >= 1) this.phase -= 1
      if (this.phase < 0) this.phase += 1

      const p2 = (this.phase + 0.5) % 1
      const g1 = Math.sin(Math.PI * this.phase)
      const g2 = Math.sin(Math.PI * p2)

      for (let ch = 0; ch < input.length; ch++) {
        const buffer = this.buffers[ch]
        buffer[this.write] = input[ch][n]

        const y = this.read(buffer, this.phase * this.window + 1) * g1
          + this.read(buffer, p2 * this.window + 1) * g2

        if (output[ch]) output[ch][n] = y
      }

      this.write = (this.write + 1) % this.length
    }

    return true
  }
}

registerProcessor('pitch-shifter', PitchShifter)
