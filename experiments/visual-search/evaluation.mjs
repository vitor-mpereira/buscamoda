const SPLITS = new Set(['calibration', 'evaluation'])
const NEGATIVE_REASONS = new Set(['catalog_absent', 'irrelevant_results', 'commercial_mismatch', 'timeout'])

function percentile(values, quantile) {
  if (values.length === 0) return null
  const sorted = [...values].sort((a, b) => a - b)
  return sorted[Math.ceil(quantile * sorted.length) - 1]
}

function assertString(value, field) {
  if (typeof value !== 'string' || value.trim() === '') throw new Error(`${field} deve ser uma string não vazia.`)
}

export function validateEvaluation(document) {
  if (document?.schema_version !== 1) throw new Error('schema_version deve ser 1.')
  assertString(document.benchmark_id, 'benchmark_id')
  assertString(document.model?.key, 'model.key')
  assertString(document.model?.version, 'model.version')
  if (!Array.isArray(document.queries) || document.queries.length === 0) throw new Error('queries deve conter ao menos uma consulta.')

  const ids = new Set()
  for (const [index, query] of document.queries.entries()) {
    const prefix = `queries[${index}]`
    assertString(query.id, `${prefix}.id`)
    if (ids.has(query.id)) throw new Error(`${prefix}.id está duplicado.`)
    ids.add(query.id)
    if (!SPLITS.has(query.split)) throw new Error(`${prefix}.split deve ser calibration ou evaluation.`)
    assertString(query.authorization_reference, `${prefix}.authorization_reference`)
    if (!Array.isArray(query.relevant_offer_ids)) throw new Error(`${prefix}.relevant_offer_ids deve ser uma lista.`)
    if (!Array.isArray(query.ranked_offer_ids)) throw new Error(`${prefix}.ranked_offer_ids deve ser uma lista.`)
    if (new Set(query.relevant_offer_ids).size !== query.relevant_offer_ids.length) throw new Error(`${prefix}.relevant_offer_ids contém duplicatas.`)
    if (new Set(query.ranked_offer_ids).size !== query.ranked_offer_ids.length) throw new Error(`${prefix}.ranked_offer_ids contém duplicatas.`)
    for (const id of [...query.relevant_offer_ids, ...query.ranked_offer_ids]) assertString(id, `${prefix}.offer_id`)
    if (!Number.isFinite(query.latency_ms) || query.latency_ms < 0) throw new Error(`${prefix}.latency_ms deve ser positivo ou zero.`)
    if (query.negative_reason !== null && query.negative_reason !== undefined && !NEGATIVE_REASONS.has(query.negative_reason)) {
      throw new Error(`${prefix}.negative_reason é inválido.`)
    }
    if (query.relevant_offer_ids.length === 0 && !query.negative_reason) {
      throw new Error(`${prefix}.negative_reason é obrigatório quando o catálogo não tem candidata útil.`)
    }
  }
  if (!document.queries.some(query => query.split === 'evaluation')) {
    throw new Error('A rodada deve conter ao menos uma consulta no split evaluation.')
  }
  return document
}

export function evaluateQueries(queries, k = 5) {
  if (!Number.isInteger(k) || k < 1) throw new Error('k deve ser um inteiro positivo.')
  let eligible = 0
  let hits = 0
  let relevantReturned = 0
  let returned = 0
  let reciprocalRanks = 0

  for (const query of queries) {
    const relevant = new Set(query.relevant_offer_ids)
    const ranking = query.ranked_offer_ids.slice(0, k)
    const firstRelevant = ranking.findIndex(id => relevant.has(id))
    returned += ranking.length
    relevantReturned += ranking.filter(id => relevant.has(id)).length
    if (relevant.size > 0) {
      eligible++
      if (firstRelevant >= 0) {
        hits++
        reciprocalRanks += 1 / (firstRelevant + 1)
      }
    }
  }

  return {
    queries: queries.length,
    eligible_queries: eligible,
    hit_at_5: eligible === 0 ? null : hits / eligible,
    coverage: queries.length === 0 ? null : hits / queries.length,
    precision_at_5: returned === 0 ? null : relevantReturned / returned,
    mrr_at_5: eligible === 0 ? null : reciprocalRanks / eligible,
    latency_p95_ms: percentile(queries.map(query => query.latency_ms), 0.95),
    negative_reasons: Object.fromEntries([...NEGATIVE_REASONS].map(reason => [reason, queries.filter(query => query.negative_reason === reason).length])),
  }
}

export function evaluateDocument(document) {
  validateEvaluation(document)
  return {
    benchmark_id: document.benchmark_id,
    model: document.model,
    calibration: evaluateQueries(document.queries.filter(query => query.split === 'calibration')),
    evaluation: evaluateQueries(document.queries.filter(query => query.split === 'evaluation')),
  }
}
