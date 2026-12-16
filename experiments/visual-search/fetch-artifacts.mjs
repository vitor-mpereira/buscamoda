import { createWriteStream } from 'node:fs'
import { mkdir, rename, rm } from 'node:fs/promises'
import { join } from 'node:path'
import { Readable, Transform } from 'node:stream'
import { pipeline } from 'node:stream/promises'
import { cache, datasetArtifacts, manifest, modelArtifact, verifyArtifact } from './artifacts.mjs'

await mkdir(cache, { recursive: true })
const artifacts = [...datasetArtifacts(), ...Object.values(manifest.models).map(modelArtifact)]
for (const artifact of artifacts) {
  const path = join(cache, artifact.file)
  try {
    await verifyArtifact(path, artifact)
    console.log(`Verificado no cache: ${artifact.file}`)
    continue
  } catch (error) {
    if (error.code !== 'ENOENT') throw error
  }

  console.log(`Baixando ${artifact.file}`)
  const temporary = join(cache, `${artifact.file}.${process.pid}.part`)
  let bytes = 0
  const bound = new Transform({
    transform(chunk, encoding, done) {
      bytes += chunk.length
      if (bytes > artifact.bytes) done(new Error(`Download maior que o declarado para ${artifact.file}.`))
      else done(null, chunk)
    },
  })
  try {
    const response = await fetch(artifact.url, { signal: AbortSignal.timeout(240_000) })
    if (!response.ok || !response.body) throw new Error(`Download de ${artifact.file} falhou com HTTP ${response.status}.`)
    await pipeline(Readable.fromWeb(response.body), bound, createWriteStream(temporary, { flags: 'wx' }))
    await verifyArtifact(temporary, artifact)
    await rename(temporary, path)
  } finally {
    await rm(temporary, { force: true })
  }
}
