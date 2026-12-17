<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'
import FilterPanel from './FilterPanel.vue'

const props = defineProps<{ open: boolean, query: URLSearchParams }>()
const emit = defineEmits<{ close: [] }>()
const dialog = ref<HTMLDialogElement>()
let returnFocus: HTMLElement | null = null

watch(() => props.open, async open => {
  await nextTick()
  if (open && !dialog.value?.open) {
    returnFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null
    document.documentElement.style.overflow = 'hidden'
    dialog.value?.showModal()
  } else if (!open && dialog.value?.open) dialog.value.close()
})

function close() { dialog.value?.close() }
function closed() {
  document.documentElement.style.overflow = ''
  emit('close')
  returnFocus?.focus()
}
function backdrop(event: MouseEvent) {
  if (event.target === dialog.value) close()
}
onBeforeUnmount(() => { document.documentElement.style.overflow = '' })
</script>

<template>
  <dialog ref="dialog" class="filter-drawer" aria-labelledby="drawer-filters-title" @click="backdrop" @close="closed" @cancel.prevent="close">
    <div class="filter-drawer__panel">
      <button class="filter-drawer__close" type="button" aria-label="Fechar filtros" @click="close">×</button>
      <FilterPanel :query="query" variant="drawer" />
    </div>
  </dialog>
</template>

<style scoped>
.filter-drawer { inline-size: min(24rem, calc(100% - 2rem)); max-block-size: calc(100% - 2rem); margin: auto 0 auto auto; padding: 0; border: 0; border-radius: var(--radius-card) 0 0 var(--radius-card); }
.filter-drawer::backdrop { background: rgb(33 33 33 / .58); }
.filter-drawer__panel { min-block-size: 100%; padding-block-start: 3.5rem; overflow-y: auto; }
.filter-drawer__close { position: absolute; z-index: 1; inset: var(--space-2) var(--space-3) auto auto; inline-size: 44px; block-size: 44px; color: var(--color-muted); font-size: 1.75rem; }
.filter-drawer :deep(.filters form) { position: static; border: 0; }
@media (min-width: 1024px) { .filter-drawer { display: none; } }
</style>
