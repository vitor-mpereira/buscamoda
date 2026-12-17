<script setup lang="ts">
import { ref } from 'vue'

const props = defineProps<{ offerSlug?: string }>()
const reason = ref('')
const message = ref('')
const state = ref<'idle' | 'sending' | 'sent' | 'error'>('idle')

async function send(useful?: boolean) {
  if (state.value === 'sending' || state.value === 'sent') return
  state.value = 'sending'
  try {
    const response = await fetch('/feedback', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
      },
      body: JSON.stringify(props.offerSlug
        ? { type: 'offer_report', offer_slug: props.offerSlug, reason_code: reason.value, message: message.value }
        : { type: 'search', useful }),
    })
    state.value = response.status === 201 ? 'sent' : 'error'
  } catch {
    state.value = 'error'
  }
}
</script>

<template>
  <section class="feedback">
    <details v-if="offerSlug">
      <summary>Denunciar informação incorreta</summary>
      <form v-if="state !== 'sent'" @submit.prevent="send()">
        <label>Motivo
          <select v-model="reason" required>
            <option value="" disabled>Selecione</option>
            <option value="price">Preço incorreto</option>
            <option value="availability">Disponibilidade incorreta</option>
            <option value="incorrect_info">Dados incorretos</option>
            <option value="other">Outro</option>
          </select>
        </label>
        <label>Detalhes (opcional)
          <textarea v-model="message" maxlength="1000" rows="3" />
        </label>
        <button :disabled="state === 'sending'">Enviar denúncia</button>
      </form>
    </details>
    <div v-else-if="state !== 'sent'" role="group" aria-label="Avaliar a busca">
      <p>Essa busca foi útil?</p>
      <button type="button" :disabled="state === 'sending'" @click="send(true)">Sim</button>
      <button type="button" :disabled="state === 'sending'" @click="send(false)">Não</button>
    </div>
    <p v-if="state === 'sent'" role="status">{{ offerSlug ? 'Denúncia enviada para revisão.' : 'Obrigado pelo feedback.' }}</p>
    <p v-if="state === 'error'" role="alert">Não foi possível enviar. Tente novamente.</p>
  </section>
</template>

<style scoped>
.feedback { margin-block: var(--space-6); }
.feedback form, .feedback label { display: grid; gap: var(--space-2); }
.feedback form { margin-block-start: var(--space-3); }
.feedback :is(button, select, textarea) { padding: var(--space-2); border: 1px solid var(--color-border); border-radius: var(--radius-control); }
.feedback button { justify-self: start; margin-inline-end: var(--space-2); }
.feedback summary { cursor: pointer; }
</style>
