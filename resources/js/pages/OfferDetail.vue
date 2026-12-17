<script setup lang="ts">
import PublicLayout from '../layouts/PublicLayout.vue'
import { recordContactClick } from '../lib/contactEvent'
import FeedbackForm from '../components/public/FeedbackForm.vue'
import OfferCard from '../components/search/OfferCard.vue'
import type { OfferDetailData, SearchOffer } from '../types/search'

const props = defineProps<{ offer: OfferDetailData, related: SearchOffer[] }>()
const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const location = [props.offer.supplier.neighborhood, props.offer.supplier.city, props.offer.supplier.state].filter(Boolean).join(' · ')
</script>

<template>
  <PublicLayout current-href="/">
    <nav class="breadcrumb" aria-label="Navegação estrutural"><a href="/">Início</a><span>/</span><a href="/busca">Ofertas</a><span>/</span><span aria-current="page">{{ offer.title }}</span></nav>
    <article class="detail">
      <section class="gallery" aria-label="Fotos da oferta">
        <img v-for="(image, index) in offer.images" :key="image.url" :src="image.url" :alt="image.alt" :loading="index === 0 ? 'eager' : 'lazy'" decoding="async">
      </section>
      <section class="detail__info">
        <p class="detail__category">{{ offer.category.name }}</p><h1>{{ offer.title }}</h1>
        <p class="detail__price">{{ offer.unit_price_cents === null ? 'Consultar fornecedor' : `${money.format(offer.unit_price_cents / 100)} / peça` }}</p>
        <p class="detail__notice">Disponibilidade informada pelo fornecedor. Confirme preço, grade e estoque antes de fechar o pedido.</p>
        <dl><div><dt>Pedido mínimo</dt><dd>{{ offer.min_order_qty ? `${offer.min_order_qty} peças` : 'Consultar' }}</dd></div><div><dt>Cor</dt><dd>{{ offer.color || 'Não informada' }}</dd></div><div><dt>Material</dt><dd>{{ offer.material || 'Não informado' }}</dd></div><div><dt>Tamanhos</dt><dd>{{ offer.size_info || 'Consultar' }}</dd></div></dl>
        <p v-if="offer.description" class="detail__description">{{ offer.description }}</p>
        <div class="supplier-box"><p>Vendido por</p><h2><a :href="`/fornecedores/${offer.supplier.slug}`">{{ offer.supplier.name }}</a></h2><span>{{ location }}</span>
          <a v-if="offer.supplier.contact" class="contact" :href="offer.supplier.contact.url" target="_blank" rel="noopener noreferrer" @click="recordContactClick">{{ offer.supplier.contact.label }}</a><p v-else>Canal oficial ainda não informado.</p>
        </div>
        <FeedbackForm :offer-slug="offer.slug" />
      </section>
    </article>
    <section v-if="related.length" class="related"><h2>Ofertas semelhantes</h2><div><OfferCard v-for="item in related" :key="item.id" :offer="item" /></div></section>
  </PublicLayout>
</template>

<style scoped>
.breadcrumb { display: flex; gap: var(--space-2); overflow: hidden; color: var(--color-muted); font-size: .875rem; white-space: nowrap; }.breadcrumb span:last-child { overflow: hidden; text-overflow: ellipsis; }
.detail { display: grid; margin-block-start: var(--space-6); gap: clamp(var(--space-6), 5vw, 5rem); }.gallery { display: grid; grid-template-columns: repeat(2, 1fr); gap: var(--space-3); }.gallery img { inline-size: 100%; aspect-ratio: 4/5; object-fit: cover; border-radius: var(--radius-card); }.gallery img:first-child:last-child { grid-column: 1/-1; }
.detail__category { color: var(--color-primary); font-weight: 700; text-transform: uppercase; }.detail h1 { margin-block-start: var(--space-2); font-size: clamp(2rem, 5vw, 3.5rem); font-weight: 850; line-height: 1.05; }.detail__price { margin-block-start: var(--space-6); color: var(--color-primary); font-size: 1.75rem; font-weight: 800; }.detail__notice { margin-block-start: var(--space-3); padding: var(--space-3); color: var(--color-warning); background: #fff7ed; border-radius: var(--radius-control); }.detail dl { margin-block-start: var(--space-6); border-block: 1px solid var(--color-border); }.detail dl div { display: flex; justify-content: space-between; gap: var(--space-4); padding-block: var(--space-3); border-bottom: 1px solid var(--color-border); }.detail dt { color: var(--color-muted); }.detail dd { font-weight: 700; text-align: end; }.detail__description { margin-block-start: var(--space-6); white-space: pre-line; }
.supplier-box { margin-block-start: var(--space-8); padding: var(--space-6); background: white; border: 1px solid var(--color-border); border-radius: var(--radius-card); }.supplier-box > p:first-child,.supplier-box span { color: var(--color-muted); }.supplier-box h2 { margin-block: var(--space-1); font-size: 1.35rem; font-weight: 800; }.contact { display: grid; min-block-size: 48px; margin-block-start: var(--space-4); place-items: center; color: white; background: var(--color-primary); border-radius: var(--radius-control); font-weight: 700; }
.related { margin-block-start: var(--space-12); }.related h2 { font-size: 1.75rem; font-weight: 800; }.related > div { display: grid; grid-template-columns: repeat(4,1fr); gap: var(--space-4); margin-block-start: var(--space-6); }
@media(min-width:768px){.detail{grid-template-columns:minmax(0,3fr) minmax(20rem,2fr)}} @media(max-width:900px){.related>div{grid-template-columns:repeat(2,1fr)}} @media(max-width:480px){.gallery{grid-template-columns:1fr}.related>div{grid-template-columns:1fr}}
</style>
