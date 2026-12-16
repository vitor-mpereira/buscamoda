<template>
  <div class="search" role="search" aria-label="Busca do catálogo">
    <div class="search__controls">
      <input
        type="search"
        aria-label="Buscar peças, modelos ou fornecedores"
        aria-describedby="catalog-search-status"
        placeholder="Buscar peças, modelos ou fornecedores"
        disabled
      >
      <button type="button" aria-label="Pesquisar por foto" aria-describedby="catalog-search-status" disabled>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
          <path d="M3 7h4l2-3h6l2 3h4a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z" stroke-linejoin="round"/>
          <circle cx="12" cy="13" r="3.5"/>
        </svg>
      </button>
      <button class="search__submit" type="button" aria-label="Buscar" aria-describedby="catalog-search-status" disabled>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="10.5" cy="10.5" r="7"/>
          <path d="m16 16 5 5" stroke-linecap="round"/>
        </svg>
      </button>
    </div>
    <p id="catalog-search-status">Busca por texto e foto em breve</p>
  </div>
</template>

<style scoped>
.search {
  min-inline-size: 0;
}

.search__controls {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 2.75rem clamp(2.75rem, 4.5vw, 4.25rem);
  overflow: hidden;
  background: var(--color-surface);
  border: 1px solid #b7b2b2;
  border-radius: var(--radius-control);
}

.search input {
  min-inline-size: 0;
  padding-inline: clamp(var(--space-2), 1.2vw, var(--space-4));
  text-overflow: ellipsis;
  color: var(--color-text);
}

.search input::placeholder {
  color: var(--color-muted);
  opacity: 1;
}

.search button {
  display: grid;
  min-block-size: 44px;
  place-items: center;
  color: var(--color-muted);
  border-inline-start: 1px solid var(--color-border);
}

.search :disabled {
  cursor: not-allowed;
  opacity: 1;
}

.search button svg {
  inline-size: var(--space-6);
  block-size: var(--space-6);
}

.search button.search__submit {
  color: var(--color-surface);
  background: color-mix(in srgb, var(--color-primary), var(--color-muted) 26%);
}

.search p {
  margin-block-start: var(--space-1);
  font-size: .8125rem;
  color: var(--color-muted);
}
</style>
