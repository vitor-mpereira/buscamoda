import os from 'node:os'
import { writeFile } from 'node:fs/promises'
import { join } from 'node:path'
import { performance } from 'node:perf_hooks'
import ort from 'onnxruntime-node'
import { cache, datasetArtifacts, manifest, modelArtifact, verifyArtifact } from './artifacts.mjs'
import { labels, loadSample } from './data.mjs'
import { nearest, retrievalMetrics, unitVector } from './metrics.mjs'
import { grayToInput } from './preprocess.mjs'

const key = process.argv[2]
if (!Object.hasOwn(manifest.models, key)) throw new Error('Selecione o modelo clip ou siglip2.')
const model = manifest.models[key]
const weights = modelArtifact(model)
await Promise.all([...datasetArtifacts(), weights].map(artifact => verifyArtifact(join(cache, artifact.file), artifact)))
const { catalog, queries, indexDigest } = await loadSample(cache)
global.gc?.()

const initialRss = process.memoryUsage().rss
const loadStart = performance.now()
const session = await ort.InferenceSession.create(join(cache, weights.file), {
  executionProviders: ['cpu'],
  graphOptimizationLevel: 'all',
  intraOpNumThreads: 2,
  interOpNumThreads: 1,
  executionMode: 'sequential',
})
const loadMs = performance.now() - loadStart

function percentile(values, quantile) {
  const sorted = [...values].sort((a, b) => a - b)
  return Number(sorted[Math.ceil(quantile * sorted.length) - 1].toFixed(2))
}

const mib = bytes => Number((bytes / 2 ** 20).toFixed(1))
async function encode(pixels) {
  const input = new ort.Tensor('float32', grayToInput(pixels, model), [1, 3, 224, 224])
  let tensor
  try {
    const result = await session.run({ pixel_values: input }, [model.output])
    tensor = result[model.output]
    if (tensor?.type !== 'float32' || tensor.dims.length !== 2 || tensor.dims[0] !== 1) {
      throw new Error('O encoder precisa retornar um vetor por imagem.')
    }
    return unitVector(tensor.data, model.dimensions)
  } finally {
    tensor?.dispose()
    input.dispose()
  }
}

let summary
try {
  if (session.inputNames.length !== 1 || session.inputNames[0] !== 'pixel_values' || !session.outputNames.includes(model.output)) {
    throw new Error(`Contrato ONNX inesperado: ${session.inputNames.join(', ')} → ${session.outputNames.join(', ')}.`)
  }

  for (const item of catalog.slice(0, 4)) await encode(item.pixels)

  const indexStarted = performance.now()
  const indexed = []
  for (const { pixels, ...item } of catalog) indexed.push({ ...item, vector: await encode(pixels) })
  const indexingMs = performance.now() - indexStarted

  const results = []
  const times = []
  const cpuStart = process.cpuUsage()
  for (const item of queries) {
    const start = performance.now()
    const vector = await encode(item.pixels)
    const neighbors = nearest(vector, indexed, 5)
    times.push(performance.now() - start)
    results.push({ label: item.label, neighbors })
  }
  const cpu = process.cpuUsage(cpuStart)
  const metrics = retrievalMetrics(results, 20)

  summary = {
    model: model.repo,
    revision: model.revision,
    license: model.license,
    graph: model.graph,
    sha256: weights.sha256,
    dimensions: model.dimensions,
    modelSizeMiB: mib(weights.bytes),
    datasetRevision: manifest.dataset.revision,
    indexDigest,
    catalogImages: catalog.length,
    queryImages: queries.length,
    queryP50Ms: percentile(times, 0.5),
    queryP95Ms: percentile(times, 0.95),
    loadSessionMs: Number(loadMs.toFixed(2)),
    indexingMs: Number(indexingMs.toFixed(2)),
    queryCpuSecondsPer1000: Number(((cpu.user + cpu.system) / queries.length / 1000).toFixed(2)),
    initialProcessRssMiB: mib(initialRss),
    peakProcessRssMiB: mib(process.resourceUsage().maxRSS * 1024),
    vectorBytesPerImage: model.dimensions * Float32Array.BYTES_PER_ELEMENT,
    metrics,
    perClass: Object.fromEntries([...labels].map(([id, label]) => [
      label, retrievalMetrics(results.filter(result => result.label === id), 20),
    ])),
    environment: {
      node: process.versions.node,
      onnxruntime: ort.env.versions.node,
      platform: os.platform(),
      arch: os.arch(),
      cpu: os.cpus()[0]?.model,
      logicalCpus: os.availableParallelism(),
      inferenceThreads: 2,
    },
  }
} finally {
  await session.release()
}

const json = JSON.stringify(summary, null, 2) + '\n'
await writeFile(join(cache, `result-${key}.json`), json)
console.log(json)
