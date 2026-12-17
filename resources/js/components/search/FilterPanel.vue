<script setup lang="ts">
const props = withDefaults(defineProps<{ query: URLSearchParams, variant?: 'sidebar' | 'drawer' }>(), { variant: 'sidebar' })
const categories = [['blusas', 'Blusas'], ['croppeds', 'Croppeds'], ['vestidos', 'Vestidos'], ['conjuntos', 'Conjuntos'], ['calcas', 'Calças'], ['moda-fitness', 'Moda fitness']]

function reais(parameter: string) {
  const value = props.query.get(parameter)
  return value === null ? '' : String(Number(value) / 100)
}

function apply(event: Event) {
  const form = event.currentTarget as HTMLFormElement
  const data = new FormData(form)
  const params = new URLSearchParams()
  for (const [name, value] of data.entries()) {
    if (typeof value === 'string' && value !== '' && name !== 'price_min' && name !== 'price_max') params.append(name, value)
  }
  for (const [field, target] of [['price_min', 'price_min_cents'], ['price_max', 'price_max_cents']]) {
    const value = data.get(field)
    if (typeof value === 'string' && value !== '') params.set(target, String(Math.round(Number(value.replace(',', '.')) * 100)))
  }
  window.location.assign(`/busca?${params}`)
}
</script>

<template>
  <aside class="filters" :class="`filters--${variant}`" :aria-labelledby="variant === 'sidebar' ? 'filters-title' : 'drawer-filters-title'">
    <form action="/busca" method="get" @submit.prevent="apply">
      <input v-if="query.get('q')" type="hidden" name="q" :value="query.get('q')">
      <input v-if="query.get('visual')" type="hidden" name="visual" :value="query.get('visual')">
      <h2 :id="variant === 'sidebar' ? 'filters-title' : 'drawer-filters-title'">Filtros</h2>
      <fieldset>
        <legend>Categoria</legend>
        <label v-for="[slug, name] in categories" :key="slug"><input type="checkbox" name="category[]" :value="slug" :checked="query.getAll('category[]').includes(slug)"> {{ name }}</label>
      </fieldset>
      <fieldset>
        <legend>Preço por peça</legend>
        <div class="filters__range"><label>mín. (R$) <input type="number" name="price_min" min="0" step="0.01" :value="reais('price_min_cents')"></label><label>máx. (R$) <input type="number" name="price_max" min="0" step="0.01" :value="reais('price_max_cents')"></label></div>
      </fieldset>
      <fieldset><legend>Pedido mínimo</legend><label>Até <input type="number" name="max_min_order_qty" min="1" :value="query.get('max_min_order_qty')"> peças</label></fieldset>
      <fieldset><legend>Região</legend><label>UF <select name="state[]" :value="query.get('state[]') ?? ''"><option value="">Todo o Brasil</option><option v-for="state in ['SP','RJ','MG','PR','SC','RS','GO','BA','PE','CE']" :key="state">{{ state }}</option></select></label></fieldset>
      <button type="submit">Aplicar filtros</button>
      <a :href="query.get('visual') ? `/busca?visual=${query.get('visual')}` : query.get('q') ? `/busca?q=${encodeURIComponent(query.get('q') ?? '')}` : '/busca'">Limpar filtros</a>
    </form>
  </aside>
</template>

<style scoped>
.filters--sidebar { inline-size: 16rem; flex: 0 0 16rem; }
.filters form { position: sticky; inset-block-start: var(--space-4); padding: var(--space-6); background: var(--color-surface); border: 1px solid var(--color-border); border-radius: var(--radius-card); }
.filters h2 { font-size: 1.25rem; font-weight: 800; }
.filters fieldset { display: grid; margin-block-start: var(--space-6); gap: var(--space-2); border: 0; }
.filters legend { margin-block-end: var(--space-2); font-weight: 700; }
.filters label { color: var(--color-muted); font-size: .875rem; }
.filters input[type="checkbox"] { margin-inline-end: var(--space-1); accent-color: var(--color-primary); }
.filters input[type="number"], .filters select { inline-size: 100%; min-block-size: 40px; margin-block-start: var(--space-1); padding-inline: var(--space-2); background: white; border: 1px solid var(--color-border); border-radius: var(--radius-control); }
.filters__range { display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-2); }
.filters button { inline-size: 100%; min-block-size: 44px; margin-block-start: var(--space-6); color: white; background: var(--color-primary); border-radius: var(--radius-control); font-weight: 700; }
.filters a { display: block; margin-block-start: var(--space-3); color: var(--color-primary); text-align: center; text-decoration: underline; }
@media (max-width: 1023px) { .filters--sidebar { display: none; } }
</style>
