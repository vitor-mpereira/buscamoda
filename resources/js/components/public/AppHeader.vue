<script setup lang="ts">
import brand from './vanilla-store.webp'
import SearchBar from './SearchBar.vue'
import { usePage } from '@inertiajs/vue3'
import { ref } from 'vue'

const page = usePage()
const signingOut = ref(false)
const logoutError = ref('')

async function logout() {
  if (signingOut.value) return
  signingOut.value = true
  logoutError.value = ''
  try {
    const token = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
    const response = await fetch('/sair', {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' },
    })
    if (!response.ok) throw new Error('logout')
    window.location.assign('/entrar')
  } catch {
    logoutError.value = 'Não foi possível sair. Tente novamente.'
    signingOut.value = false
  }
}

defineEmits<{ openImageSearch: [] }>()
</script>

<template>
  <header class="app-header">
    <div class="app-header__inner">
      <a class="app-header__brand" href="/busca">
        <img :src="brand" width="480" height="360" alt="Vanilla Store">
        <span>Fornecedores</span>
      </a>
      <div class="app-header__search"><SearchBar @open-image-search="$emit('openImageSearch')" /></div>
      <nav class="app-header__account" aria-label="Conta e administração">
        <a class="app-header__account-link" href="/conta">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.5" /><path d="M5 21v-2a7 7 0 0 1 14 0v2" /></svg>
          Minha conta
        </a>
        <a v-if="page?.props?.isAdmin" class="app-header__admin-link" href="/admin">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m10 5-7 7 7 7M3 12h18" /></svg>
          Voltar ao painel
        </a>
        <button class="app-header__logout" type="button" :disabled="signingOut" @click="logout">{{ signingOut ? 'Saindo…' : 'Sair' }}</button>
        <p v-if="logoutError" role="alert">{{ logoutError }}</p>
      </nav>
    </div>
  </header>
</template>

<style scoped>
.app-header {
  border-bottom: 1px solid var(--color-border);
}

.app-header__inner {
  display: grid;
  align-items: center;
  gap: var(--space-3);
  max-width: var(--container-max);
  margin-inline: auto;
  padding: var(--space-3) var(--page-gutter);
}

.app-header__brand {
  inline-size: clamp(10rem, 17vw, 15.875rem);
  border-radius: var(--radius-control);
}

.app-header__brand img {
  inline-size: 180px;
  block-size: 70px;
  object-fit: cover;
}
.app-header__brand { display: grid; justify-items: center; background: var(--color-brand-soft); padding-bottom: 10px; }
.app-header__brand span { font-size: .65rem; text-transform: uppercase; letter-spacing: .2em; }

.app-header__search { min-inline-size: 0; }
.app-header__account { display: flex; flex-wrap: wrap; gap: var(--space-2); }
.app-header__account a { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-block-size: 44px; padding: 10px 14px; border-radius: var(--radius-control); font-size: .875rem; font-weight: 650; text-decoration: none; white-space: nowrap; }
.app-header__account svg { inline-size: 20px; block-size: 20px; flex-shrink: 0; }
.app-header__logout { min-block-size: 44px; padding: 10px 14px; border: 1px solid var(--color-border); border-radius: var(--radius-control); font-size: .875rem; font-weight: 650; cursor: pointer; }
.app-header__logout:disabled { opacity: .6; cursor: wait; }
.app-header__account p { flex-basis: 100%; color: var(--color-error); font-size: .875rem; }
.app-header__account-link { border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); }
.app-header__admin-link { border: 1px solid var(--color-primary); background: var(--color-primary); color: white; }
.app-header__account a:hover { filter: brightness(.95); }
.app-header__account a:focus-visible { outline: 2px solid var(--color-primary); outline-offset: 3px; }

@media (min-width: 768px) {
  .app-header__inner {
    grid-template-columns: minmax(0, 1fr) auto;
    min-block-size: 5rem;
    padding-block: var(--space-4);
  }
  .app-header__search { grid-column: 1 / -1; grid-row: 2; }
  .app-header__account { justify-content: end; }
}
@media (min-width: 1200px) {
  .app-header__inner { grid-template-columns: auto minmax(240px, 1fr) auto; gap: 24px; }
  .app-header__search { grid-column: auto; grid-row: auto; }
}
@media (max-width: 767px) {
  .app-header__account { grid-row: 2; }
  .app-header__account a { flex: 1; }
}
</style>
