<script setup lang="ts">
import brand from './brand.svg'
import SearchBar from './SearchBar.vue'

defineEmits<{ openImageSearch: [] }>()
</script>

<template>
  <header class="app-header">
    <div class="app-header__inner">
      <a class="app-header__brand" href="/">
        <img :src="brand" width="254" height="52" alt="BuscaModa Atacado">
      </a>
      <SearchBar @open-image-search="$emit('openImageSearch')" />
      <a href="/conta">Minha conta</a>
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
  block-size: auto;
}

@media (min-width: 768px) {
  .app-header__inner {
    grid-template-columns: minmax(0, 21.3rem) minmax(0, 48.625rem);
    min-block-size: 5rem;
    padding-block: var(--space-2);
  }
}
</style>
