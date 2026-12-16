const SOURCE_SIZE = 28
const TARGET_SIZE = 224

function cubic(distance) {
  const x = Math.abs(distance)
  if (x < 1) return 1.5 * x ** 3 - 2.5 * x ** 2 + 1
  if (x < 2) return -0.5 * x ** 3 + 2.5 * x ** 2 - 4 * x + 2
  return 0
}

function resizeTaps(radius, weightFor) {
  return Array.from({ length: TARGET_SIZE }, (_, target) => {
    const center = (target + 0.5) * SOURCE_SIZE / TARGET_SIZE - 0.5
    const start = Math.max(0, Math.floor(center) - radius + 1)
    const end = Math.min(SOURCE_SIZE - 1, Math.floor(center) + radius)
    const weights = Array.from({ length: end - start + 1 }, (_, i) => weightFor(center - start - i))
    const total = weights.reduce((sum, weight) => sum + weight, 0)
    return { start, weights: weights.map(weight => weight / total) }
  })
}

const resize = {
  bicubic: resizeTaps(2, cubic),
  bilinear: resizeTaps(1, x => Math.max(0, 1 - Math.abs(x))),
}

export function grayToInput(pixels, { mean, std, resize: method }) {
  if (pixels.length !== SOURCE_SIZE ** 2) throw new Error('O benchmark requer imagens quadradas de 28 px.')
  const taps = resize[method]
  if (!taps) throw new Error('Método de redimensionamento desconhecido.')

  const rows = new Float32Array(SOURCE_SIZE * TARGET_SIZE)
  for (let y = 0; y < SOURCE_SIZE; y++) {
    for (let x = 0; x < TARGET_SIZE; x++) {
      const { start, weights } = taps[x]
      let value = 0
      for (const [offset, weight] of weights.entries()) value += pixels[y * SOURCE_SIZE + start + offset] * weight
      rows[y * TARGET_SIZE + x] = value
    }
  }

  const plane = TARGET_SIZE ** 2
  const output = new Float32Array(3 * plane)
  for (let y = 0; y < TARGET_SIZE; y++) {
    const { start, weights } = taps[y]
    for (let x = 0; x < TARGET_SIZE; x++) {
      let value = 0
      for (const [offset, weight] of weights.entries()) value += rows[(start + offset) * TARGET_SIZE + x] * weight
      const byte = Math.max(0, Math.min(255, Math.round(value)))
      const scaled = byte / 255
      for (let channel = 0; channel < 3; channel++) {
        output[channel * plane + y * TARGET_SIZE + x] = (scaled - mean[channel]) / std[channel]
      }
    }
  }
  return output
}
