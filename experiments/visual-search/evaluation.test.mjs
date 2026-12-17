import assert from 'node:assert/strict'
import test from 'node:test'
import { evaluateDocument, validateEvaluation } from './evaluation.mjs'

const query = (overrides = {}) => ({
  id: 'query-1', split: 'evaluation', authorization_reference: 'private-ref-1',
  relevant_offer_ids: ['offer-a'], ranked_offer_ids: ['offer-x', 'offer-a'], latency_ms: 120,
  negative_reason: null, ...overrides,
})

test('calculates quality, coverage and latency without mixing calibration data', () => {
  const result = evaluateDocument({
    schema_version: 1, benchmark_id: 'pilot-1', model: { key: 'siglip2', version: 'v1' },
    queries: [
      query(),
      query({ id: 'query-2', relevant_offer_ids: [], ranked_offer_ids: [], latency_ms: 300, negative_reason: 'catalog_absent' }),
      query({ id: 'query-3', split: 'calibration', ranked_offer_ids: ['offer-a'], latency_ms: 10 }),
    ],
  })
  assert.equal(result.evaluation.hit_at_5, 1)
  assert.equal(result.evaluation.coverage, 0.5)
  assert.equal(result.evaluation.precision_at_5, 0.5)
  assert.equal(result.evaluation.mrr_at_5, 0.5)
  assert.equal(result.evaluation.latency_p95_ms, 300)
  assert.equal(result.evaluation.negative_reasons.catalog_absent, 1)
  assert.equal(result.calibration.queries, 1)
})

test('rejects missing authorization, duplicate ids and unclassified negatives', () => {
  const base = { schema_version: 1, benchmark_id: 'pilot-1', model: { key: 'siglip2', version: 'v1' } }
  assert.throws(() => validateEvaluation({ ...base, queries: [query({ authorization_reference: '' })] }), /authorization_reference/)
  assert.throws(() => validateEvaluation({ ...base, queries: [query(), query()] }), /duplicado/)
  assert.throws(() => validateEvaluation({ ...base, queries: [query({ relevant_offer_ids: [], negative_reason: null })] }), /negative_reason/)
  assert.throws(() => validateEvaluation({ ...base, queries: [query({ split: 'calibration' })] }), /split evaluation/)
})
