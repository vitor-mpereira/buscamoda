<script setup lang="ts">
defineProps<{
  items: readonly {
    label: string
    href?: string
  }[]
  currentHref: string
}>()
</script>

<template>
  <nav class="category-nav" aria-label="Categorias e fornecedores">
    <ul class="category-nav__items" tabindex="0" aria-label="Lista de categorias e fornecedores">
      <li v-for="item in items" :key="item.label">
        <a v-if="item.href" :href="item.href" :aria-current="item.href === currentHref ? 'page' : undefined">
          {{ item.label }}
        </a>
        <span v-else aria-disabled="true">{{ item.label }}</span>
      </li>
    </ul>
  </nav>
</template>

<style scoped>
.category-nav {
  border-bottom: 1px solid var(--color-border);
}

.category-nav__items {
  display: flex;
  gap: clamp(var(--space-1), 2vw, var(--space-8));
  max-width: var(--container-max);
  margin-inline: auto;
  padding-inline: var(--page-gutter);
  overflow-x: auto;
  list-style: none;
}

.category-nav a,
.category-nav span {
  display: flex;
  align-items: center;
  min-block-size: 48px;
  padding-inline: var(--space-4);
  border-bottom: 3px solid transparent;
  white-space: nowrap;
}

.category-nav span {
  color: var(--color-muted);
}

.category-nav a:hover,
.category-nav a[aria-current="page"] {
  color: var(--color-primary);
}

.category-nav a[aria-current="page"] {
  border-bottom-color: currentColor;
  font-weight: 700;
}

.category-nav__items:focus-visible,
.category-nav a:focus-visible {
  outline-offset: -3px;
}

@media (max-width: 1023px) {
  .category-nav__items {
    padding-block-end: var(--space-1);
    scrollbar-width: thin;
  }
}

@media (min-width: 1280px) {
  .category-nav__items {
    font-size: 1.125rem;
  }
}
</style>
