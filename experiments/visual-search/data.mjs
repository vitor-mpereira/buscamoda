import { createHash } from 'node:crypto'
import { readFile } from 'node:fs/promises'
import { gunzipSync } from 'node:zlib'
import { join } from 'node:path'

export const labels = new Map([
  [0, 'Camiseta/blusa'],
  [1, 'Calça'],
  [2, 'Pulôver'],
  [3, 'Vestido'],
  [4, 'Casaco'],
  [6, 'Camisa'],
])

export function readIdx(images, classes) {
  if (images.length < 16 || classes.length < 8 || images.readUInt32BE(0) !== 2051 || classes.readUInt32BE(0) !== 2049) {
    throw new Error('Cabeçalho IDX inválido.')
  }
  const count = images.readUInt32BE(4)
  const width = images.readUInt32BE(12)
  const height = images.readUInt32BE(8)
  if (width !== 28 || height !== 28 || count !== classes.readUInt32BE(4)
    || count * width * height + 16 !== images.length || count + 8 !== classes.length) {
    throw new Error('Dimensões ou contagem IDX divergentes.')
  }

  return { pixels: images.subarray(16), labels: classes.subarray(8), width, height }
}

function seededRandom(seed) {
  let state = seed >>> 0
  return () => {
    state ^= state << 13
    state ^= state >>> 17
    state ^= state << 5
    return (state >>> 0) / 0x1_0000_0000
  }
}

export function balancedSample(dataset, count, seed, seen = new Set()) {
  const random = seededRandom(seed)
  const result = []
  const imageSize = dataset.width * dataset.height
  for (const label of labels.keys()) {
    const group = []
    for (const [index, candidate] of dataset.labels.entries()) {
      if (candidate === label) group.push(index)
    }
    for (let i = group.length - 1; i > 0; i--) {
      const j = Math.floor(random() * (i + 1))
      ;[group[i], group[j]] = [group[j], group[i]]
    }
    let selected = 0
    for (const index of group) {
      const start = index * imageSize
      const pixels = dataset.pixels.subarray(start, start + imageSize)
      const digest = createHash('sha256').update(pixels).digest('hex')
      if (seen.has(digest)) continue

      seen.add(digest)
      result.push({ index, label, pixels: Buffer.from(pixels) })
      if (++selected === count) break
    }
    if (selected !== count) throw new Error(`Amostra insuficiente para a classe ${label}.`)
  }
  return result
}

export async function loadSample(cache) {
  const data = async name => gunzipSync(await readFile(join(cache, name)))
  const train = readIdx(await data('train-images-idx3-ubyte.gz'), await data('train-labels-idx1-ubyte.gz'))
  const test = readIdx(await data('t10k-images-idx3-ubyte.gz'), await data('t10k-labels-idx1-ubyte.gz'))
  const seen = new Set()
  const catalog = balancedSample(train, 20, 4281, seen)
  const queries = balancedSample(test, 8, 4282, seen)
  const indexDigest = createHash('sha256').update(JSON.stringify([
    catalog.map(item => item.index), queries.map(item => item.index),
  ])).digest('hex')
  return { catalog, queries, indexDigest }
}
