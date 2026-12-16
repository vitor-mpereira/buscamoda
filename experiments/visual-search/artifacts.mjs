import { createHash } from 'node:crypto'
import { createReadStream } from 'node:fs'
import { readFile, stat } from 'node:fs/promises'
import { fileURLToPath } from 'node:url'

export const manifest = JSON.parse(await readFile(new URL('./artifacts.json', import.meta.url), 'utf8'))
export const cache = fileURLToPath(new URL('../../private/visual-search/cache/', import.meta.url))

export async function verifyArtifact(path, artifact) {
  const file = await stat(path)
  if (!file.isFile() || file.size !== artifact.bytes) throw new Error(`Tamanho inesperado para ${artifact.file}.`)

  const hash = createHash('sha256')
  for await (const chunk of createReadStream(path)) hash.update(chunk)
  if (hash.digest('hex') !== artifact.sha256) throw new Error(`SHA-256 divergente para ${artifact.file}.`)
}

export function modelArtifact(model) {
  return {
    ...model.artifact,
    url: `https://huggingface.co/${model.repo}/resolve/${model.revision}/${model.graph}?download=true`,
  }
}

export function datasetArtifacts() {
  return manifest.dataset.files.map(artifact => ({
    ...artifact,
    url: `https://raw.githubusercontent.com/zalandoresearch/fashion-mnist/${manifest.dataset.revision}/data/fashion/${artifact.file}`,
  }))
}
