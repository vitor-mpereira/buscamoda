<script setup lang="ts">
defineProps<{ appName: string }>()
</script>

<template>
  <main class="grid min-h-screen place-content-center gap-3 bg-stone-50 px-6 text-center text-stone-900">
    <h1 class="text-3xl font-bold">{{ appName }}</h1>
    <p>Ambiente de desenvolvimento</p>
  </main>
</template>
