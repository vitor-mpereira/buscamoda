<script setup lang="ts">
import { ref } from 'vue'
import ImageSearchDialog from '../components/public/ImageSearchDialog.vue'
import PublicLayout from '../layouts/PublicLayout.vue'

defineProps<{ appName: string }>()
const imageSearchOpen = ref(false)
</script>

<template>
  <PublicLayout current-href="/" @open-image-search="imageSearchOpen = true">
    <section class="hero" aria-labelledby="home-title">
      <div class="hero__content">
        <p class="hero__eyebrow">Moda feminina no atacado</p>
        <h1 id="home-title">Encontre a peça que sua loja procura</h1>
        <p>Pesquise por descrição ou use uma foto para comparar modelos e condições diretamente com fornecedores.</p>
        <div class="hero__actions">
          <form action="/api/v1/search" method="get" role="search" aria-label="Busca principal">
            <label for="home-search">O que você procura?</label>
            <div>
              <input id="home-search" name="q" type="search" maxlength="120" placeholder="Ex.: regata de linho bege">
              <button type="submit">Buscar peças</button>
            </div>
          </form>
          <button class="hero__photo" type="button" @click="imageSearchOpen = true">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 7h4l2-3h6l2 3h4a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" stroke-linejoin="round"/><circle cx="12" cy="13" r="3.5"/></svg>
            Pesquisar por foto
          </button>
        </div>
      </div>
      <div class="hero__visual" aria-hidden="true">
        <span class="hero__card hero__card--back"></span>
        <span class="hero__card hero__card--front"><strong>Compare</strong><small>preço · mínimo · região</small></span>
      </div>
    </section>

    <section class="steps" aria-labelledby="steps-title">
      <p class="section-eyebrow">Simples e direto</p>
      <h2 id="steps-title">Como funciona</h2>
      <ol>
        <li><span>1</span><div><strong>Descreva ou envie uma foto</strong><p>Use as informações que você já tem sobre a peça.</p></div></li>
        <li><span>2</span><div><strong>Compare ofertas semelhantes</strong><p>Veja preço por peça, pedido mínimo e região.</p></div></li>
        <li><span>3</span><div><strong>Fale com o fornecedor</strong><p>Confirme disponibilidade e condições no canal oficial.</p></div></li>
      </ol>
    </section>

    <section class="trust" aria-label="Compromissos do BuscaModa">
      <p><strong>Catálogo autorizado</strong><span>Somente ofertas com origem e permissão registradas.</span></p>
      <p><strong>Sem checkout</strong><span>Você compara e negocia diretamente com o fornecedor.</span></p>
      <p><strong>Foto temporária</strong><span>Sua consulta não entra no catálogo nem treina modelos.</span></p>
    </section>

    <footer class="home-footer"><span>{{ appName }}</span><p>Busque, compare e confirme as condições com o fornecedor.</p></footer>
    <ImageSearchDialog :open="imageSearchOpen" @close="imageSearchOpen = false" />
  </PublicLayout>
</template>

<style scoped>
.hero { display: grid; min-block-size: 31rem; align-items: center; gap: var(--space-8); padding: clamp(var(--space-8), 7vw, 6rem) clamp(var(--space-4), 5vw, 5rem); overflow: hidden; background: #f1e5e7; border-radius: 1rem; }
.hero__content { max-inline-size: 46rem; }
.hero__eyebrow, .section-eyebrow { color: var(--color-primary); font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
.hero h1 { max-inline-size: 43rem; margin-block-start: var(--space-3); font-size: clamp(2.25rem, 6vw, 4.5rem); font-weight: 850; letter-spacing: -.04em; line-height: 1.02; }
.hero__content > p:not(.hero__eyebrow) { max-inline-size: 40rem; margin-block-start: var(--space-4); color: var(--color-muted); font-size: clamp(1rem, 2vw, 1.25rem); }
.hero__actions { display: grid; max-inline-size: 45rem; margin-block-start: var(--space-8); gap: var(--space-3); }
.hero form label { display: block; margin-block-end: var(--space-2); font-weight: 700; }
.hero form div { display: grid; grid-template-columns: 1fr auto; overflow: hidden; background: white; border: 1px solid var(--color-border); border-radius: var(--radius-control); }
.hero input { min-inline-size: 0; min-block-size: 52px; padding-inline: var(--space-4); }
.hero form button { padding-inline: var(--space-6); color: white; background: var(--color-primary); font-weight: 700; }
.hero__photo { display: inline-flex; min-block-size: 48px; align-items: center; justify-content: center; gap: var(--space-2); padding-inline: var(--space-4); color: var(--color-primary); background: white; border: 1px solid var(--color-primary); border-radius: var(--radius-control); font-weight: 700; }
.hero__photo:hover { color: white; background: var(--color-primary); }
.hero__photo svg { inline-size: 1.5rem; }
.hero__visual { position: relative; min-block-size: 19rem; }
.hero__card { position: absolute; display: grid; inline-size: min(15rem, 58vw); aspect-ratio: 3 / 4; align-content: end; padding: var(--space-6); background: linear-gradient(145deg, #b86e80, #6d2638); border: .5rem solid white; border-radius: 1rem; box-shadow: 0 24px 50px rgb(112 40 59 / .22); color: white; }
.hero__card--back { inset: 0 auto auto 18%; rotate: -8deg; opacity: .55; }
.hero__card--front { inset: 2rem 8% auto auto; rotate: 5deg; }
.hero__card strong { font-size: 1.5rem; }
.hero__card small { margin-block-start: var(--space-1); }
.steps { padding-block: clamp(var(--space-12), 7vw, 6rem); }
.steps h2 { margin-block-start: var(--space-2); font-size: clamp(2rem, 4vw, 3rem); font-weight: 800; }
.steps ol { display: grid; margin-block-start: var(--space-8); gap: var(--space-4); list-style: none; }
.steps li { display: flex; gap: var(--space-4); padding: var(--space-6); background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius-card); }
.steps li > span { display: grid; flex: 0 0 2.75rem; block-size: 2.75rem; place-items: center; color: white; background: var(--color-primary); border-radius: 50%; font-weight: 800; }
.steps strong { font-size: 1.125rem; }
.steps li p { margin-block-start: var(--space-2); color: var(--color-muted); }
.trust { display: grid; gap: var(--space-4); padding: var(--space-8); background: #252122; border-radius: 1rem; color: white; }
.trust p { display: grid; gap: var(--space-1); }
.trust span { color: #d6d0d1; }
.home-footer { display: flex; justify-content: space-between; gap: var(--space-4); padding-block: var(--space-8); color: var(--color-muted); border-top: 1px solid var(--color-border); }
.home-footer span { color: var(--color-primary); font-weight: 800; }
@media (min-width: 768px) { .hero { grid-template-columns: minmax(0, 3fr) minmax(17rem, 2fr); } .hero__actions { grid-template-columns: minmax(0, 1fr) auto; align-items: end; } .steps ol, .trust { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 767px) { .hero form div { grid-template-columns: 1fr; } .hero form button { min-block-size: 48px; } .hero__visual { display: none; } .home-footer { display: grid; } }
</style>
