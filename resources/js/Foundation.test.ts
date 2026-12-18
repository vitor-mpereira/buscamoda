// @vitest-environment jsdom
import { createApp } from 'vue'
import { expect, it } from 'vitest'
import Foundation from './pages/Foundation.vue'

it('apresenta o serviço com acesso por cadastro e login', () => {
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'Vanilla Fornecedores' })
  app.mount(root)
  try {
    expect(root.querySelector('h1')?.textContent).toContain('Encontre a peça')
    expect(root.querySelector('a[href="/entrar"]')).not.toBeNull()
    expect(root.querySelector('a[href="/cadastro"]')).not.toBeNull()
    expect(root.querySelector('a[href="#conteudo"]')).not.toBeNull()
    expect(root.querySelector('form, input[type="file"], a[href="/fornecedores"], a[href="/busca"]')).toBeNull()
    expect(root.querySelector('main')?.textContent).toContain('acesso ativo')
  } finally {
    app.unmount()
  }
})
