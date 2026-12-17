import assert from 'node:assert/strict'

const [base, offerSlug, supplierSlug] = process.argv.slice(2)
if (!base || !offerSlug || !supplierSlug) {
  console.error('Uso: node experiments/check-indexing.mjs ORIGEM SLUG_OFERTA SLUG_FORNECEDOR')
  process.exit(2)
}

const { origin } = new URL(base)

async function get(path) {
  const response = await fetch(new URL(path, origin), {
    redirect: 'manual',
    signal: AbortSignal.timeout(10000),
  })
  assert.equal(response.status, 200, `${path} deve responder HTTP 200`)
  return { headers: response.headers, body: await response.text() }
}

const offerPath = `/ofertas/${encodeURIComponent(offerSlug)}`
const supplierPath = `/fornecedores/${encodeURIComponent(supplierSlug)}`
const [robots, sitemap, search, offer, supplier] = await Promise.all([
  get('/robots.txt'),
  get('/sitemap.xml'),
  get('/busca'),
  get(offerPath),
  get(supplierPath),
])

assert.ok(robots.body.split(/\r?\n/u).includes(`Sitemap: ${origin}/sitemap.xml`), 'robots.txt deve anunciar o sitemap da origem consultada')
assert.ok(sitemap.headers.get('content-type')?.startsWith('application/xml'), 'sitemap deve ser servido como XML')
assert.ok(!/<loc>[^<]*\/(?:busca|admin|api)(?:[/?<]|$)/u.test(sitemap.body), 'sitemap deve excluir busca, admin e APIs')
assert.equal(search.headers.get('x-robots-tag'), 'noindex', 'busca deve responder com noindex')

for (const [path, page] of [[offerPath, offer], [supplierPath, supplier]]) {
  assert.ok(sitemap.body.includes(`<loc>${origin}${path}</loc>`), `${path} deve constar no sitemap`)
  assert.ok(page.body.includes(`rel="canonical" href="${origin}${path}"`), `${path} deve apontar para a URL canônica`)
  assert.ok(page.body.includes('name="robots" content="index, follow"'), `${path} deve permitir indexação`)
  assert.ok(page.body.includes('<main id="catalog-initial">'), `${path} deve incluir conteúdo no HTML inicial`)
}

console.log('Indexação verificada para busca, oferta e fornecedor.')
