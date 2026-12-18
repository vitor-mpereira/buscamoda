<script setup lang="ts">
import brand from '../components/public/brand.svg'
defineProps<{ appName: string, isAdmin?: boolean }>()
</script>
<template>
  <div class="showcase">
    <a class="skip" href="#conteudo">Ir para o conteúdo</a>
    <header><a href="/"><img :src="brand" width="254" height="52" alt="BuscaModa Atacado"></a><nav aria-label="Acesso"><a v-if="isAdmin" class="button" href="/admin">Voltar ao painel</a><template v-else><a href="/entrar">Entrar</a><a class="button" href="/cadastro">Criar conta</a></template></nav></header>
    <main id="conteudo" tabindex="-1">
      <section class="hero">
        <p>Curadoria para quem vive de moda</p>
        <h1>Encontre a peça que sua loja procura</h1>
        <p>Um catálogo selecionado com fotos próprias, organizado para ajudar você a descobrir peças e conhecer seus fornecedores.</p>
        <a class="button" href="/cadastro">Quero conhecer o catálogo</a>
        <a class="login" href="/entrar">Já tenho conta</a>
        <p class="note">O catálogo é exclusivo para lojistas com e-mail confirmado e acesso ativo, liberado pela administração.</p>
      </section>
      <section class="benefits" aria-label="O que você encontra">
        <article><h2>Curadoria de peças</h2><p>Fotos próprias e informações organizadas para facilitar sua pesquisa.</p></article>
        <article><h2>Busca por descrição ou foto</h2><p>Encontre peças do catálogo usando as referências que você já tem.</p></article>
        <article><h2>Conexão com fornecedores</h2><p>Na área exclusiva, descubra de quem é a peça e consulte os canais de contato.</p></article>
      </section>
    </main>
    <footer><span>{{ appName }}</span><a href="/uso-e-privacidade">Uso e privacidade</a></footer>
  </div>
</template>
<style scoped>
.showcase { min-height: 100vh; background: var(--color-bg); color: var(--color-text); font-family: var(--font-public); }
header, main, footer { max-width: var(--container-max); margin: auto; padding: var(--space-6) var(--page-gutter); }
header, nav, footer { display: flex; align-items: center; justify-content: space-between; gap: 24px; }
header img { max-width: 100%; height: auto; }
.button { display: inline-flex; align-items: center; min-height: 48px; padding: 12px 24px; background: var(--color-primary); color: white; border-radius: var(--radius-control); font-weight: 700; }
.hero { padding: clamp(28px, 7vw, 96px); background: #f1e5e7; border-radius: 20px; }
h1 { max-width: 850px; margin-block: 20px; font-size: clamp(2.5rem, 6vw, 5rem); font-weight: 800; line-height: 1.05; letter-spacing: -.04em; }
.hero p { max-width: 650px; line-height: 1.6; }
.hero .button { margin-top: 28px; }
.login { display: inline-block; margin: 20px; text-decoration: underline; }
.note { margin-top: 20px; font-size: .875rem; color: var(--color-muted); }
.benefits { display: grid; grid-template-columns: repeat(3, 1fr); gap: 32px; padding-block: 64px; }
h2 { font-size: 1.5rem; font-weight: 750; margin-bottom: 12px; }
.benefits p { color: var(--color-muted); line-height: 1.6; }
footer { border-top: 1px solid var(--color-border); }
.skip:not(:focus) { position: absolute; clip-path: inset(50%); }
.skip:focus { display: block; padding: 12px; }
@media(max-width:650px) { header, footer { flex-wrap: wrap; } header img { width: 200px; } .benefits { grid-template-columns: 1fr; } .login { display: block; margin-inline-start: 0; } }
</style>
