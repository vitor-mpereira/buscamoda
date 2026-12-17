// @vitest-environment jsdom
import { createApp, nextTick } from 'vue'
import { expect, it } from 'vitest'
import Foundation from './pages/Foundation.vue'

it('mantém a busca e a navegação pública acessíveis', () => {
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'BuscaModa Atacado' })
  app.mount(root)

  try {
    const search = root.querySelector('[role="search"]')
    expect(search?.querySelector('input')?.getAttribute('name')).toBe('q')
    expect(search?.querySelector('button[aria-label="Pesquisar por foto"]')).not.toBeNull()
    expect(search?.querySelector('button[type="submit"]')).not.toBeNull()
    expect(root.querySelector('nav [aria-current="page"]')?.getAttribute('href')).toBe('/')
    expect(root.querySelector('nav a[href="/fornecedores"]')).not.toBeNull()
    expect(root.querySelectorAll('nav [aria-disabled="true"]')).toHaveLength(5)
    expect(root.querySelector('a[href="#conteudo"]')?.textContent).toBe('Ir para o conteúdo')
    expect(root.querySelector('main')?.id).toBe('conteudo')
  } finally {
    app.unmount()
  }
})

it('exibe a proposta de valor e os passos da home', () => {
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'Projeto de teste' })
  app.mount(root)
  expect(root.querySelector('h1')?.textContent).toContain('Encontre a peça')
  expect(root.querySelector('main')?.textContent).toContain('Projeto de teste')
  expect(root.querySelectorAll('.steps li')).toHaveLength(3)
  app.unmount()
})

it('abre o modal e rejeita um formato de arquivo não permitido', async () => {
  Object.defineProperties(HTMLDialogElement.prototype, {
    showModal: { configurable: true, value() { this.setAttribute('open', '') } },
    close: { configurable: true, value() { this.removeAttribute('open'); this.dispatchEvent(new Event('close')) } },
  })
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'BuscaModa Atacado' })
  app.mount(root)

  root.querySelector<HTMLButtonElement>('.hero__photo')?.click()
  await nextTick()
  await nextTick()
  const dialog = root.querySelector('dialog')
  expect(dialog?.hasAttribute('open')).toBe(true)

  const input = dialog?.querySelector<HTMLInputElement>('input[type="file"]')
  Object.defineProperty(input, 'files', { configurable: true, value: [new File(['texto'], 'arquivo.txt', { type: 'text/plain' })] })
  input?.dispatchEvent(new Event('change'))
  await nextTick()
  expect(dialog?.querySelector('[role="alert"]')?.textContent).toContain('JPEG, PNG ou WebP')
  app.unmount()
})
