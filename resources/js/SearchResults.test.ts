// @vitest-environment jsdom
import { createApp } from 'vue'
import { afterEach, expect, it, vi } from 'vitest'
import SearchResults from './pages/SearchResults.vue'

afterEach(() => vi.unstubAllGlobals())

function supportDialog() {
  Object.defineProperties(HTMLDialogElement.prototype, {
    showModal: { configurable: true, value() { this.setAttribute('open', '') } },
    close: { configurable: true, value() { this.removeAttribute('open'); this.dispatchEvent(new Event('close')) } },
  })
}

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

it('abre e fecha o drawer devolvendo foco e scroll ao documento', async () => {
  supportDialog()
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
    ok: true, status: 200,
    json: async () => ({ data: [], meta: { page: 1, per_page: 24, total: 0, last_page: 1 } }),
  }))
  const root = document.createElement('div')
  document.body.append(root)
  const app = createApp(SearchResults)
  app.mount(root)
  const trigger = root.querySelector<HTMLButtonElement>('.filter-trigger')!
  trigger.focus()
  trigger.click()
  await Promise.resolve(); await Promise.resolve()
  const dialog = root.querySelector<HTMLDialogElement>('.filter-drawer')!
  await vi.waitFor(() => expect(dialog.hasAttribute('open')).toBe(true))
  expect(document.documentElement.style.overflow).toBe('hidden')
  dialog.querySelector<HTMLButtonElement>('.filter-drawer__close')?.click()
  expect(document.documentElement.style.overflow).toBe('')
  expect(document.activeElement).toBe(trigger)
  await Promise.resolve()

  trigger.click(); await Promise.resolve(); await Promise.resolve()
  await vi.waitFor(() => expect(dialog.hasAttribute('open')).toBe(true))
  dialog.dispatchEvent(new MouseEvent('click', { bubbles: true }))
  expect(dialog.hasAttribute('open')).toBe(false)
  await Promise.resolve()

  trigger.click(); await Promise.resolve(); await Promise.resolve()
  await vi.waitFor(() => expect(dialog.hasAttribute('open')).toBe(true))
  dialog.dispatchEvent(new Event('cancel', { cancelable: true }))
  expect(dialog.hasAttribute('open')).toBe(false)
  app.unmount(); root.remove()
})
