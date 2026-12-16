import assert from 'node:assert/strict'
import test from 'node:test'
import { balancedSample, labels, readIdx } from './data.mjs'
import { nearest, retrievalMetrics, unitVector } from './metrics.mjs'
import { grayToInput } from './preprocess.mjs'

test('reads IDX and selects reproducible, non-overlapping samples', () => {
  const classes = Buffer.from([...labels.keys()].flatMap(label => [label, label, label, label]))
  const images = Buffer.alloc(16 + classes.length * 28 * 28)
  const labelFile = Buffer.alloc(8 + classes.length)
  ;[2051, classes.length, 28, 28].forEach((value, i) => images.writeUInt32BE(value, i * 4))
  labelFile.writeUInt32BE(2049, 0)
  labelFile.writeUInt32BE(classes.length, 4)
  classes.copy(labelFile, 8)
  for (let i = 0; i < classes.length; i++) images.fill(i, 16 + i * 784, 16 + (i + 1) * 784)
  const data = readIdx(images, labelFile)
  const seen = new Set()
  const first = balancedSample(data, 2, 123, seen).map(item => item.index)
  const second = balancedSample(data, 2, 456, seen).map(item => item.index)
  assert.deepEqual(first, balancedSample(data, 2, 123).map(item => item.index))
  assert.equal(new Set([...first, ...second]).size, classes.length)
  assert.throws(() => readIdx(images.subarray(0, -1), labelFile), /contagem/)
})

test('normalizes embeddings and sorts equal scores by image index', () => {
  assert.deepEqual(unitVector(Float32Array.of(3, 4), 2), new Float32Array([0.6, 0.8]))
  assert.throws(() => unitVector(Float32Array.of(1), 2), /Dimensão/)
  assert.throws(() => unitVector(Float32Array.of(0, 0), 2), /nulo/)
  assert.throws(() => unitVector(Float32Array.of(Infinity, 0), 2), /finitos/)

  const ranking = nearest(Float32Array.of(1, 0), [
    { index: 5, label: 1, vector: Float32Array.of(1, 0) },
    { index: 3, label: 0, vector: Float32Array.of(1, 0) },
    { index: 0, label: 0, vector: Float32Array.of(0, 1) },
  ], 2)
  assert.deepEqual(ranking.map(item => item.index), [3, 5])
})

test('keeps hit rate separate from precision and recall', () => {
  const neighbors = values => values.map(label => ({ label }))
  const result = retrievalMetrics([
    { label: 0, neighbors: neighbors([0, 1, 1, 1, 0]) },
    { label: 1, neighbors: neighbors([0, 1, 0, 0, 0]) },
  ], 20)
  assert.equal(result.hitAt1, 0.5)
  assert.equal(result.hitAt5, 1)
  assert.equal(result.precisionAt5, 0.3)
  assert.equal(result.recallAt5, 0.075)
})

test('preserves uniform images and applies each RGB normalization channel', () => {
  for (const resize of ['bicubic', 'bilinear']) {
    const pixels = grayToInput(Buffer.alloc(784, 255), {
      resize, mean: [0.5, 0, 1], std: [0.5, 0.5, 1],
    })
    const plane = 224 ** 2
    assert.equal(pixels.length, 3 * plane)
    assert.ok(pixels.subarray(0, plane).every(value => value === 1))
    assert.ok(pixels.subarray(plane, 2 * plane).every(value => value === 2))
    assert.ok(pixels.subarray(2 * plane).every(value => value === 0))
  }
})
