let graph = null

export function audioGraph(audio) {
  if (!graph) {
    const ctx = new AudioContext()
    const source = ctx.createMediaElementSource(audio)
    const input = ctx.createGain()
    const output = ctx.createGain()
    const analyser = ctx.createAnalyser()

    source.connect(input)
    input.connect(output)
    output.connect(analyser)
    analyser.connect(ctx.destination)

    graph = { ctx, input, output, analyser }
  }

  if (graph.ctx.state === 'suspended') graph.ctx.resume()

  return graph
}
