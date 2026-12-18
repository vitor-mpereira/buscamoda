<script setup lang="ts">
import { ref } from 'vue'
import ImageSearchDialog from '../components/public/ImageSearchDialog.vue'
import PublicLayout from '../layouts/PublicLayout.vue'

const imageSearchOpen = ref(false)
</script>

<template>
  <PublicLayout current-href="/uso-e-privacidade" @open-image-search="imageSearchOpen = true">
    <article class="usage">
      <h1>Uso e privacidade</h1>
      <section>
        <h2>Busca por imagem</h2>
        <p>Use uma foto da peça que você procura. Evite enviar imagens com rostos, documentos ou outros dados pessoais.</p>
        <p>A imagem e os dados usados para compará-la com o catálogo ficam temporariamente disponíveis para a sua sessão. O sistema os remove automaticamente após a expiração da busca.</p>
      </section>
      <section>
        <h2>Ofertas e contato</h2>
        <p>Confirme preço, estoque e pedido mínimo com o fornecedor antes de fechar um pedido. O canal de contato abre fora do Vanilla Fornecedores e a foto da busca não é encaminhada com ele.</p>
      </section>
      <section>
        <h2>Avaliações e denúncias</h2>
        <p>Você pode avaliar uma busca ou denunciar dados incorretos na página da oferta. A equipe revisa as denúncias. Evite incluir dados pessoais no relato.</p>
      </section>
    </article>
    <ImageSearchDialog :open="imageSearchOpen" @close="imageSearchOpen = false" />
  </PublicLayout>
</template>

<style scoped>
.usage { max-inline-size: 70ch; }
.usage h1 { font-size: 2rem; font-weight: 800; }
.usage section { margin-block-start: var(--space-6); }
.usage h2 { font-size: 1.25rem; font-weight: 700; }
.usage p { margin-block-start: var(--space-2); }
</style>
