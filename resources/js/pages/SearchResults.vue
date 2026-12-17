<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import ImageSearchDialog from '../components/public/ImageSearchDialog.vue'
import FeedbackForm from '../components/public/FeedbackForm.vue'
import FilterPanel from '../components/search/FilterPanel.vue'
import FilterDrawer from '../components/search/FilterDrawer.vue'
import OfferCard from '../components/search/OfferCard.vue'
import PublicLayout from '../layouts/PublicLayout.vue'
import type { SearchOffer, SearchResponse } from '../types/search'

const query = new URLSearchParams(window.location.search)
const offers = ref<SearchOffer[]>([])
const meta = ref({ page: 1, per_page: 24, total: 0, last_page: 1 })
const state = ref<'loading' | 'loaded' | 'processing' | 'error' | 'expired'>('loading')
const message = ref('')
const imageSearchOpen = ref(false)
const filtersOpen = ref(false)
const visualId = query.get('visual')
const isVisual = computed(() => Boolean(visualId))
const title = computed(() => isVisual.value ? 'Resultados por imagem' : query.get('q') ? `Resultados para “${query.get('q')}”` : 'Todas as peças')

function apiUrl() {
  const params = new URLSearchParams(query)
  params.delete('visual')
  if (visualId) {
    params.delete('q')
    params.set('sort', 'relevance')
    return `/api/v1/search/${encodeURIComponent(visualId)}?${params}`
  }
  return `/api/v1/search?${params}`
}

async function load() {
  state.value = 'loading'
  message.value = ''
  try {
    const response = await fetch(apiUrl(), { headers: { Accept: 'application/json' } })
    const body = await response.json() as SearchResponse & { message?: string }
    if (response.status === 410) {
      state.value = 'expired'; message.value = 'Esta busca por imagem expirou. Envie a foto novamente.'; return
    }
    if (!response.ok) throw new Error(body.message ?? 'Não foi possível carregar os resultados.')
    if (Array.isArray(body.data)) {
      offers.value = body.data
    } else {
      if (body.data.status === 'pending' || body.data.status === 'processing') {
        state.value = 'processing'; message.value = 'A imagem ainda está sendo analisada.'; return
      }
      if (body.data.status === 'failed') {
        state.value = 'error'; message.value = body.data.fallback?.message ?? 'Não foi possível analisar a imagem.'; return
      }
      offers.value = body.data.offers ?? []
      if (body.data.fallback) message.value = body.data.fallback.message
    }
    if (body.meta) meta.value = body.meta
    state.value = 'loaded'
  } catch (error) {
    state.value = 'error'
    message.value = error instanceof Error ? error.message : 'Não foi possível carregar os resultados.'
  }
}

function updateParam(name: string, value: string) {
  const params = new URLSearchParams(query)
  if (value) params.set(name, value); else params.delete(name)
  params.delete('page')
  window.location.assign(`/busca?${params}`)
}

function page(number: number) {
  const params = new URLSearchParams(query)
  params.set('page', String(number))
  window.location.assign(`/busca?${params}`)
}

onMounted(load)
</script>

<template>
  <PublicLayout current-href="/" @open-image-search="imageSearchOpen = true">
    <header class="results-heading">
      <div>
        <p>{{ isVisual ? 'Compare modelos semelhantes no atacado' : 'Catálogo autorizado de moda no atacado' }}</p>
        <h1>{{ title }}</h1>
        <p v-if="state === 'loaded'" class="results-heading__count">{{ meta.total }} {{ meta.total === 1 ? 'oferta encontrada' : 'ofertas encontradas' }}</p>
      </div>
      <div class="results-heading__actions">
        <button v-if="isVisual" type="button" @click="imageSearchOpen = true">Trocar foto</button>
        <button class="filter-trigger" type="button" :aria-expanded="filtersOpen" aria-controls="mobile-filters" @click="filtersOpen = true">Filtros</button>
        <label class="sort-control">Ordenar por
          <select :value="query.get('sort') ?? 'relevance'" :disabled="isVisual" @change="updateParam('sort', ($event.target as HTMLSelectElement).value)">
            <option value="relevance">Mais relevantes</option><option value="recent">Mais recentes</option><option value="price_asc">Menor preço</option><option value="price_desc">Maior preço</option>
          </select>
        </label>
      </div>
    </header>

    <div class="results-layout">
      <FilterPanel :query="query" />
      <section class="results" aria-live="polite" :aria-busy="state === 'loading'">
        <div v-if="state === 'loading'" class="offer-grid" aria-label="Carregando ofertas">
          <div v-for="item in 8" :key="item" class="skeleton"><span></span><i></i><i></i><i></i></div>
        </div>
        <div v-else-if="state !== 'loaded'" class="results-state">
          <h2>{{ state === 'processing' ? 'Analisando sua imagem' : state === 'expired' ? 'Busca expirada' : 'Não foi possível mostrar as ofertas' }}</h2>
          <p>{{ message }}</p>
          <button v-if="state === 'processing'" type="button" @click="load">Verificar novamente</button>
          <button v-else-if="isVisual" type="button" @click="imageSearchOpen = true">Enviar outra foto</button>
          <button v-else type="button" @click="load">Tentar novamente</button>
        </div>
        <div v-else-if="offers.length === 0" class="results-state">
          <h2>Nenhuma oferta encontrada</h2><p>{{ message || 'Tente remover alguns filtros ou buscar com outros termos.' }}</p>
          <a href="/busca">Limpar busca e filtros</a>
        </div>
        <template v-else>
          <div class="offer-grid"><OfferCard v-for="offer in offers" :key="offer.id" :offer="offer" :visual="isVisual" /></div>
          <nav v-if="meta.last_page > 1" class="pagination" aria-label="Paginação dos resultados">
            <button type="button" :disabled="meta.page <= 1" @click="page(meta.page - 1)">Anterior</button>
            <span>Página {{ meta.page }} de {{ meta.last_page }}</span>
            <button type="button" :disabled="meta.page >= meta.last_page" @click="page(meta.page + 1)">Próxima</button>
          </nav>
        </template>
        <FeedbackForm v-if="state === 'loaded'" />
      </section>
    </div>
    <FilterDrawer id="mobile-filters" :open="filtersOpen" :query="query" @close="filtersOpen = false" />
    <ImageSearchDialog :open="imageSearchOpen" @close="imageSearchOpen = false" />
  </PublicLayout>
</template>

<style scoped>
.results-heading { display: flex; align-items: end; justify-content: space-between; gap: var(--space-6); padding-block-end: var(--space-6); border-bottom: 1px solid var(--color-border); }
.results-heading > div > p:first-child { color: var(--color-primary); font-weight: 700; }
.results-heading h1 { margin-block-start: var(--space-1); font-size: clamp(1.75rem, 4vw, 2.5rem); font-weight: 800; }
.results-heading__count { margin-block-start: var(--space-2); color: var(--color-muted); }
.results-heading__actions { display: flex; align-items: end; gap: var(--space-3); }
.results-heading__actions button, .results-heading select { min-block-size: 44px; padding-inline: var(--space-3); background: white; border: 1px solid var(--color-border); border-radius: var(--radius-control); }
.results-heading__actions button { color: var(--color-primary); font-weight: 700; }
.filter-trigger { display: none; }
.results-heading label { display: grid; gap: var(--space-1); color: var(--color-muted); font-size: .8125rem; }
.results-layout { display: flex; align-items: start; gap: var(--space-4); padding-block-start: var(--space-6); }
.results { min-inline-size: 0; flex: 1; }
.offer-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: var(--space-4); }
.skeleton { overflow: hidden; background: white; border-radius: var(--radius-card); }
.skeleton span { display: block; aspect-ratio: 4 / 5; background: #eee9e8; animation: pulse 1.4s infinite alternate; }
.skeleton i { display: block; block-size: .8rem; margin: var(--space-4); background: #eee9e8; border-radius: 999px; }
.skeleton i + i { inline-size: 70%; }
.results-state { display: grid; min-block-size: 24rem; place-content: center; justify-items: center; padding: var(--space-8); background: white; border: 1px solid var(--color-border); border-radius: var(--radius-card); text-align: center; }
.results-state h2 { font-size: 1.5rem; font-weight: 800; }
.results-state p { max-inline-size: 34rem; margin-block-start: var(--space-2); color: var(--color-muted); }
.results-state button, .results-state a { margin-block-start: var(--space-6); padding: var(--space-3) var(--space-6); color: white; background: var(--color-primary); border-radius: var(--radius-control); font-weight: 700; }
.pagination { display: flex; align-items: center; justify-content: center; gap: var(--space-4); margin-block-start: var(--space-8); }
.pagination button { min-block-size: 44px; padding-inline: var(--space-4); color: var(--color-primary); background: white; border: 1px solid var(--color-border); border-radius: var(--radius-control); }
.pagination button:disabled { color: var(--color-muted); opacity: .5; }
@keyframes pulse { to { opacity: .45; } }
@media (prefers-reduced-motion: reduce) { .skeleton span { animation: none; } }
@media (max-width: 1279px) { .offer-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 1023px) { .offer-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .filter-trigger { display: block; } }
@media (max-width: 767px) { .results-heading { display: grid; } .results-heading__actions { inline-size: 100%; justify-content: space-between; } .results-heading__actions > * { flex: 1; } .sort-control select { inline-size: 100%; } }
@media (max-width: 420px) { .offer-grid { grid-template-columns: 1fr; } }
</style>
