// @vitest-environment jsdom
import { createApp } from 'vue'
import { afterEach, expect, it, vi } from 'vitest'
import SearchResults from './pages/SearchResults.vue'

afterEach(() => vi.unstubAllGlobals())

it('carrega e apresenta ofertas retornadas pela busca pública', async () => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
    ok: true, status: 200,
    json: async () => ({
      data: [{
        id: 1, slug: 'regata-linho', title: 'Regata de linho', unit_price_cents: 4590, currency: 'BRL', min_order_qty: 6,
        availability: 'available', observed_at: '2026-12-17T12:00:00Z', last_confirmed_at: null,
        images: [], category: { slug: 'blusas', name: 'Blusas' },
        supplier: { slug: 'luma', name: 'Luma Atacado', city: 'São Paulo', state: 'SP', neighborhood: 'Brás' },
      }],
      meta: { page: 1, per_page: 24, total: 1, last_page: 1 },
    }),
  }))
  const root = document.createElement('div')
  const app = createApp(SearchResults)
  app.mount(root)
  await vi.waitFor(() => expect(root.querySelector('.offer-card h2')?.textContent).toBe('Regata de linho'))
  expect(root.textContent).toContain('R$ 45,90')
  expect(root.textContent).toContain('1 oferta encontrada')
  expect(root.querySelector('.offer-card a')?.getAttribute('href')).toBe('/ofertas/regata-linho')
  app.unmount()
})

it('apresenta estado vazio sem inventar ofertas', async () => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
    ok: true, status: 200,
    json: async () => ({ data: [], meta: { page: 1, per_page: 24, total: 0, last_page: 1 } }),
  }))
  const root = document.createElement('div')
  const app = createApp(SearchResults)
  app.mount(root)
  await vi.waitFor(() => expect(root.textContent).toContain('Nenhuma oferta encontrada'))
  expect(root.querySelectorAll('.offer-card')).toHaveLength(0)
  app.unmount()
})
