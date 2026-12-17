<script setup lang="ts">
import type { SearchOffer } from '../../types/search'
import { ref } from 'vue'

const props = defineProps<{ offer: SearchOffer, visual?: boolean }>()
const imageFailed = ref(false)
const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const date = new Intl.DateTimeFormat('pt-BR', { day: '2-digit', month: 'short' })
function freshness() {
  const value = props.offer.last_confirmed_at ?? props.offer.observed_at
  return value ? `Atualizado em ${date.format(new Date(value))}` : 'Atualização não informada'
}
</script>

<template>
  <article class="offer-card">
    <div class="offer-card__media">
      <img v-if="offer.images[0] && !imageFailed" :src="offer.images[0].url" :alt="offer.images[0].alt" loading="lazy" @error="imageFailed = true">
      <div v-else class="offer-card__placeholder" role="img" :aria-label="`Foto indisponível de ${offer.title}`">Foto indisponível</div>
      <span v-if="visual">Visual semelhante</span>
    </div>
    <div class="offer-card__body">
      <p class="offer-card__category">{{ offer.category.name }}</p>
      <h2>{{ offer.title }}</h2>
      <p class="offer-card__price">
        <strong v-if="offer.unit_price_cents !== null">{{ money.format(offer.unit_price_cents / 100) }}</strong>
        <strong v-else>Consultar fornecedor</strong>
        <span v-if="offer.unit_price_cents !== null"> / peça</span>
      </p>
      <p class="offer-card__supplier">{{ offer.supplier.name }}</p>
      <dl>
        <div><dt>Região</dt><dd>{{ offer.supplier.city }} · {{ offer.supplier.state }}</dd></div>
        <div><dt>Pedido mínimo</dt><dd>{{ offer.min_order_qty ? `${offer.min_order_qty} peças` : 'Consultar' }}</dd></div>
      </dl>
      <p class="offer-card__freshness">{{ freshness() }}</p>
      <a :href="`/ofertas/${offer.slug}`">Ver fornecedor</a>
    </div>
  </article>
</template>

<style scoped>
.offer-card { display: flex; min-inline-size: 0; flex-direction: column; overflow: hidden; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius-card); }
.offer-card__media { position: relative; aspect-ratio: 4 / 5; background: #eee9e8; }
.offer-card__media img { inline-size: 100%; block-size: 100%; object-fit: cover; }
.offer-card__placeholder { display: grid; block-size: 100%; place-items: center; color: var(--color-muted); }
.offer-card__media span { position: absolute; inset: var(--space-3) auto auto var(--space-3); padding: var(--space-1) var(--space-2); color: var(--color-primary); background: rgb(255 255 255 / .92); border-radius: 999px; font-size: .75rem; font-weight: 700; }
.offer-card__body { display: flex; flex: 1; flex-direction: column; padding: var(--space-4); }
.offer-card__category { color: var(--color-primary); font-size: .75rem; font-weight: 700; text-transform: uppercase; }
.offer-card h2 { min-block-size: 2.75rem; margin-block-start: var(--space-1); overflow: hidden; font-size: 1rem; font-weight: 700; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
.offer-card__price { margin-block-start: var(--space-3); color: var(--color-primary); }
.offer-card__price strong { font-size: clamp(1.125rem, 2vw, 1.45rem); }
.offer-card__price span { color: var(--color-muted); font-size: .8125rem; }
.offer-card__supplier { margin-block-start: var(--space-3); font-weight: 700; }
.offer-card dl { display: grid; margin-block-start: var(--space-2); gap: var(--space-1); color: var(--color-muted); font-size: .8125rem; }
.offer-card dl div { display: flex; justify-content: space-between; gap: var(--space-2); }
.offer-card dt { font-weight: 600; }
.offer-card dd { text-align: end; }
.offer-card__freshness { margin-block: var(--space-3); color: var(--color-muted); font-size: .75rem; }
.offer-card a { display: grid; min-block-size: 44px; margin-block-start: auto; place-items: center; color: white; background: var(--color-primary); border-radius: var(--radius-control); font-weight: 700; }
.offer-card a:hover { background: var(--color-primary-hover); }
</style>
