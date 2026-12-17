<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, watch } from 'vue'

const props = defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()
const dialog = ref<HTMLDialogElement>()
const input = ref<HTMLInputElement>()
const file = ref<File>()
const preview = ref<string>()
const error = ref('')
const status = ref<'idle' | 'sending' | 'processing' | 'completed' | 'failed'>('idle')
let timer: number | undefined

watch(() => props.open, async open => {
  await nextTick()
  if (open && !dialog.value?.open) dialog.value?.showModal()
  if (!open && dialog.value?.open) dialog.value.close()
})

function reset() {
  if (preview.value) URL.revokeObjectURL(preview.value)
  file.value = undefined
  preview.value = undefined
  error.value = ''
  status.value = 'idle'
  if (input.value) input.value.value = ''
  if (timer) window.clearTimeout(timer)
}

function closed() {
  reset()
  emit('close')
}

function close() {
  dialog.value?.close()
}

function select(event: Event) {
  error.value = ''
  const selected = (event.target as HTMLInputElement).files?.[0]
  if (!selected) return
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type)) {
    error.value = 'Envie uma imagem JPEG, PNG ou WebP.'
    return
  }
  if (selected.size > 8 * 1024 * 1024) {
    error.value = 'A imagem deve ter no máximo 8 MB.'
    return
  }
  if (preview.value) URL.revokeObjectURL(preview.value)
  file.value = selected
  preview.value = URL.createObjectURL(selected)
}

function csrfToken() {
  return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? ''
}

async function poll(location: string, delay = 1000): Promise<void> {
  timer = window.setTimeout(async () => {
    try {
      const response = await fetch(location, { headers: { Accept: 'application/json' } })
      const body = await response.json()
      if (!response.ok || body.data?.status === 'failed') {
        error.value = body.data?.fallback?.message ?? 'Não foi possível concluir a busca por imagem.'
        status.value = 'failed'
      } else if (body.data?.status === 'completed') {
        status.value = 'completed'
        window.location.assign(`/busca?visual=${encodeURIComponent(body.data.id)}`)
      } else {
        await poll(location, Math.min(delay + 1000, 3000))
      }
    } catch {
      error.value = 'Não foi possível consultar o resultado. Verifique sua conexão.'
      status.value = 'failed'
    }
  }, delay)
}

async function submit() {
  if (!file.value || status.value === 'sending' || status.value === 'processing') return
  error.value = ''
  status.value = 'sending'
  const data = new FormData()
  data.append('image', file.value)
  try {
    const response = await fetch('/api/v1/search/image', {
      method: 'POST', body: data,
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
    })
    const body = await response.json()
    if (!response.ok) {
      error.value = body.errors?.image?.[0] ?? body.message ?? 'Não foi possível enviar a imagem.'
      status.value = 'failed'
      return
    }
    const location = response.headers.get('Location')
    if (!location) throw new Error('Resposta sem endereço de acompanhamento.')
    status.value = 'processing'
    await poll(location)
  } catch {
    error.value = 'Não foi possível enviar a imagem. Verifique sua conexão.'
    status.value = 'failed'
  }
}

onBeforeUnmount(reset)
</script>

<template>
  <dialog ref="dialog" class="image-dialog" aria-labelledby="image-dialog-title" @close="closed" @cancel.prevent="close">
    <div class="image-dialog__panel">
      <button class="image-dialog__close" type="button" aria-label="Fechar busca por foto" @click="close">×</button>
      <p class="image-dialog__eyebrow">Busca visual</p>
      <h2 id="image-dialog-title">Encontre peças usando uma foto</h2>
      <p class="image-dialog__intro">A imagem serve somente para esta consulta e será apagada automaticamente.</p>

      <div v-if="preview" class="image-dialog__preview">
        <img :src="preview" alt="Prévia da foto selecionada">
        <button v-if="status === 'idle' || status === 'failed'" type="button" @click="input?.click()">Trocar foto</button>
      </div>
      <button v-else class="image-dialog__picker" type="button" @click="input?.click()">
        <span aria-hidden="true">＋</span>
        Escolher foto
        <small>JPEG, PNG ou WebP · até 8 MB</small>
      </button>
      <input ref="input" class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" @change="select">

      <p v-if="error" class="image-dialog__error" role="alert">{{ error }}</p>
      <p v-if="status === 'processing'" class="image-dialog__status" role="status">Analisando a imagem… você pode manter esta janela aberta.</p>
      <p v-if="status === 'completed'" class="image-dialog__success" role="status">Imagem analisada com sucesso.</p>

      <button class="image-dialog__submit" type="button" :disabled="!file || status === 'sending' || status === 'processing' || status === 'completed'" @click="submit">
        {{ status === 'sending' ? 'Enviando…' : status === 'processing' ? 'Processando…' : 'Pesquisar esta foto' }}
      </button>
      <p class="image-dialog__notice">Os resultados podem ser semelhantes, não necessariamente idênticos.</p>
    </div>
  </dialog>
</template>

<style scoped>
.image-dialog { inline-size: min(36rem, calc(100% - 2rem)); max-block-size: calc(100% - 2rem); padding: 0; border: 0; border-radius: var(--radius-card); box-shadow: 0 24px 64px rgb(33 33 33 / .24); }
.image-dialog::backdrop { background: rgb(33 33 33 / .58); }
.image-dialog__panel { position: relative; padding: clamp(var(--space-6), 5vw, var(--space-8)); }
.image-dialog__close { position: absolute; inset: var(--space-3) var(--space-3) auto auto; inline-size: 44px; block-size: 44px; font-size: 1.75rem; color: var(--color-muted); }
.image-dialog__eyebrow { color: var(--color-primary); font-weight: 700; text-transform: uppercase; letter-spacing: .08em; }
.image-dialog h2 { margin-block-start: var(--space-2); font-size: clamp(1.5rem, 4vw, 2rem); font-weight: 800; }
.image-dialog__intro { margin-block-start: var(--space-2); color: var(--color-muted); }
.image-dialog__picker { display: grid; inline-size: 100%; min-block-size: 13rem; margin-block-start: var(--space-6); place-items: center; align-content: center; gap: var(--space-2); color: var(--color-primary); border: 2px dashed var(--color-border); border-radius: var(--radius-card); font-weight: 700; }
.image-dialog__picker span { font-size: 2rem; }
.image-dialog__picker small { color: var(--color-muted); font-weight: 400; }
.image-dialog__preview { display: grid; margin-block-start: var(--space-6); gap: var(--space-2); justify-items: center; }
.image-dialog__preview img { max-block-size: 18rem; border-radius: var(--radius-card); object-fit: contain; }
.image-dialog__preview button { color: var(--color-primary); text-decoration: underline; }
.image-dialog__submit { inline-size: 100%; min-block-size: 48px; margin-block-start: var(--space-6); color: white; background: var(--color-primary); border-radius: var(--radius-control); font-weight: 700; }
.image-dialog__submit:hover:not(:disabled) { background: var(--color-primary-hover); }
.image-dialog__submit:disabled { cursor: not-allowed; opacity: .5; }
.image-dialog__error, .image-dialog__status, .image-dialog__success { margin-block-start: var(--space-3); }
.image-dialog__error { color: var(--color-error); }
.image-dialog__success { color: var(--color-success); }
.image-dialog__notice { margin-block-start: var(--space-3); color: var(--color-muted); font-size: .8125rem; text-align: center; }
.sr-only { position: absolute; inline-size: 1px; block-size: 1px; overflow: hidden; clip-path: inset(50%); }
</style>
