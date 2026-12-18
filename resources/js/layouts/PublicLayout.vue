<script setup lang="ts">
import AppHeader from '../components/public/AppHeader.vue'
import CategoryNav from '../components/public/CategoryNav.vue'

const navigation = [
  { label: 'Todas as peças', href: '/busca' },
  { label: 'Blusas' },
  { label: 'Vestidos' },
  { label: 'Conjuntos' },
  { label: 'Calças' },
  { label: 'Moda fitness' },
  { label: 'Fornecedores', href: '/fornecedores' },
]

defineProps<{ currentHref: string }>()
defineEmits<{ openImageSearch: [] }>()
</script>

<template>
  <div class="public-layout">
    <a class="public-layout__skip" href="#conteudo">Ir para o conteúdo</a>
    <AppHeader @open-image-search="$emit('openImageSearch')" />
    <CategoryNav :items="navigation" :current-href="currentHref" />
    <main id="conteudo" class="public-layout__main" tabindex="-1">
      <slot />
    </main>
    <footer class="public-layout__footer">
      <a href="/uso-e-privacidade">Uso e privacidade</a>
    </footer>
  </div>
</template>

<style scoped>
.public-layout {
  min-block-size: 100vh;
  background: var(--color-bg);
  color: var(--color-text);
  font-family: var(--font-public);
}

.public-layout :deep(:focus-visible) {
  outline: 2px solid var(--color-primary);
}

.public-layout__skip {
  position: fixed;
  z-index: 1;
  inset: var(--space-3) auto auto var(--page-gutter);
  padding: var(--space-3) var(--space-4);
  background: var(--color-surface);
  border-radius: var(--radius-control);
}

.public-layout__skip:not(:focus) {
  clip-path: inset(50%);
}

.public-layout__main, .public-layout__footer {
  max-inline-size: var(--container-max);
  margin-inline: auto;
  padding: var(--space-8) var(--page-gutter);
}
</style>
