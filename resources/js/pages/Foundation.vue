<script setup lang="ts">
import PublicLayout from '../layouts/PublicLayout.vue'

defineProps<{ appName: string }>()
</script>

<template>
  <PublicLayout current-href="/">
    <h1 class="text-2xl font-bold md:text-4xl">{{ appName }}</h1>
    <p class="mt-2 text-[var(--color-muted)]">Ambiente de desenvolvimento</p>
  </PublicLayout>
</template>
