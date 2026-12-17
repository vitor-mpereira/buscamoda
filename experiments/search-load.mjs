const [origin, countArg = '30', workersArg = '3', ...queries] = process.argv.slice(2)
const count = Number(countArg)
const workers = Number(workersArg)

if (!origin || !Number.isInteger(count) || count < 1 || count > 10000
  || !Number.isInteger(workers) || workers < 1 || workers > Math.min(count, 32) || queries.length === 0) {
  console.error('Uso: node experiments/search-load.mjs ORIGEM REQUISIÇÕES CONCORRÊNCIA "termo 1" "termo 2"')
  process.exit(2)
}

const endpoint = new URL('/api/v1/search', origin)
const durations = []
const failures = new Map()
let next = 0

function fail(reason) {
  failures.set(reason, (failures.get(reason) ?? 0) + 1)
}

const runStarted = performance.now()
await Promise.all(Array.from({ length: workers }, async () => {
  while (next < count) {
    const index = next++
    const url = new URL(endpoint)
    url.searchParams.set('q', queries[index % queries.length])
    const started = performance.now()
    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal: AbortSignal.timeout(10000),
        redirect: 'manual',
      })
      const body = await response.text()
      if (response.status !== 200) {
        fail(`HTTP ${response.status}`)
      } else if (!Array.isArray(JSON.parse(body).data)) {
        fail('resposta inesperada')
      } else {
        durations.push(performance.now() - started)
      }
    } catch (error) {
      fail(error.name === 'TimeoutError' ? 'timeout' : 'falha de transporte ou resposta')
    }
  }
}))

durations.sort((a, b) => a - b)
const p95 = durations[Math.ceil(durations.length * 0.95) - 1]
console.log(JSON.stringify({
  requests: count,
  concurrency: workers,
  successful: durations.length,
  failures: Object.fromEntries(failures),
  duration_ms: Math.round(performance.now() - runStarted),
  client_p95_ms: p95 === undefined ? null : Math.round(p95),
}, null, 2))
process.exitCode = failures.size ? 1 : 0
