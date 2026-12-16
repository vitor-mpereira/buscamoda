// @vitest-environment jsdom
import { createApp } from 'vue'
import { expect, it } from 'vitest'
import Foundation from './pages/Foundation.vue'

it('exibe o nome recebido e identifica o ambiente de desenvolvimento', () => {
  const root = document.createElement('div')
  const app = createApp(Foundation, { appName: 'Projeto de teste' })
  app.mount(root)
  expect(root.querySelector('h1')?.textContent).toBe('Projeto de teste')
  expect(root.querySelector('main')?.textContent).toContain('Ambiente de desenvolvimento')
  app.unmount()
})
