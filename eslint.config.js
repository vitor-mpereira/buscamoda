import js from '@eslint/js'
import ts from 'typescript-eslint'
import vue from 'eslint-plugin-vue'

export default [
  js.configs.recommended,
  ...ts.configs.recommended,
  ...vue.configs['flat/essential'],
  {
    files: ['**/*.vue'],
    languageOptions: {
      parserOptions: { parser: ts.parser },
      globals: {
        document: 'readonly', window: 'readonly', fetch: 'readonly', URL: 'readonly',
        FormData: 'readonly', File: 'readonly', Event: 'readonly',
        HTMLDialogElement: 'readonly', HTMLInputElement: 'readonly', HTMLMetaElement: 'readonly',
        HTMLSelectElement: 'readonly', HTMLFormElement: 'readonly', HTMLElement: 'readonly',
        MouseEvent: 'readonly', URLSearchParams: 'readonly',
      },
    },
    rules: { 'vue/multi-word-component-names': 'off' },
  },
]
