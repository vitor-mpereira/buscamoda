// @vitest-environment jsdom
import { createApp } from 'vue'
import { expect, it } from 'vitest'
import Foundation from './pages/Foundation.vue'

it('identifica os controles indisponíveis e mantém a navegação disponível acessível', () => {
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'BuscaModa Atacado' })
  app.mount(root)

  try {
    const search = root.querySelector('[role="search"]')
    expect(search?.querySelector('input')?.disabled).toBe(true)
    expect(Array.from(search!.querySelectorAll('button')).map(button => [button.ariaLabel, button.disabled]))
      .toEqual([['Pesquisar por foto', true], ['Buscar', true]])
    expect(search?.querySelector('#catalog-search-status')?.textContent).toContain('em breve')
    expect(root.querySelector('nav [aria-current="page"]')?.getAttribute('href')).toBe('/')
    expect(root.querySelectorAll('nav [aria-disabled="true"]')).toHaveLength(6)
    expect(root.querySelector('a[href="#conteudo"]')?.textContent).toBe('Ir para o conteúdo')
    expect(root.querySelector('main')?.id).toBe('conteudo')
  } finally {
    app.unmount()
  }
})

it('exibe o nome recebido e identifica o ambiente de desenvolvimento', () => {
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'Projeto de teste' })
  app.mount(root)
  expect(root.querySelector('h1')?.textContent).toBe('Projeto de teste')
  expect(root.querySelector('main')?.textContent).toContain('Ambiente de desenvolvimento')
  app.unmount()
})
