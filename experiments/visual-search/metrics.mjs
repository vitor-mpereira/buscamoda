export function unitVector(vector, dimensions) {
  if (vector.length !== dimensions) throw new Error('Dimensão inesperada do vetor.')

  const squaredNorm = vector.reduce((sum, value) => sum + value * value, 0)
  if (!Number.isFinite(squaredNorm) || squaredNorm === 0) {
    throw new Error('Vetor nulo ou com valores não finitos.')
  }

  const norm = Math.sqrt(squaredNorm)
  return vector.map(value => value / norm)
}

export function nearest(query, catalog, k) {
  return catalog.map(item => {
    let score = 0
    for (let index = 0; index < query.length; index++) score += query[index] * item.vector[index]
    return { ...item, score }
  }).sort((a, b) => b.score - a.score || a.index - b.index).slice(0, k)
}

export function retrievalMetrics(results, relevantPerQuery, k = 5) {
  if (results.length === 0 || relevantPerQuery < 1) throw new Error('Resultados sem candidatos relevantes.')

  let hits1 = 0
  let hits5 = 0
  let matches = 0
  for (const { label, neighbors } of results) {
    if (neighbors.length !== k) throw new Error('Quantidade inesperada de vizinhos.')
    if (neighbors[0].label === label) hits1++
    const relevant = neighbors.filter(neighbor => neighbor.label === label).length
    if (relevant > 0) hits5++
    matches += relevant
  }

  return {
    queries: results.length,
    hits1,
    hits5,
    matches,
    hitAt1: hits1 / results.length,
    hitAt5: hits5 / results.length,
    precisionAt5: matches / (results.length * k),
    recallAt5: matches / (results.length * relevantPerQuery),
  }
}
