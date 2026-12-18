<script setup lang="ts">
import brand from '../components/public/vanilla-store.webp'
defineProps<{ appName: string, isAdmin?: boolean, plans?: Record<string, { name: string, price_cents: number, mentoring_minutes?: number }> }>()
const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
</script>
<template>
  <div class="showcase">
    <a class="skip" href="#conteudo">Ir para o conteúdo</a>
    <header><a class="brand" href="/"><img :src="brand" width="480" height="360" alt="Vanilla Store"><span>Fornecedores</span></a><nav aria-label="Acesso"><a v-if="isAdmin" class="button" href="/admin">Voltar ao painel</a><template v-else><a href="/entrar">Entrar</a><a class="button" href="/cadastro">Criar conta</a></template></nav></header>
    <main id="conteudo" tabindex="-1">
      <section class="hero">
        <p class="eyebrow">Curadoria de moda para lojistas, por Vanilla Store</p>
        <h1>Encontre a peça.<br><em>Descubra o fornecedor.</em></h1>
        <p class="hero-copy">O olhar de quem seleciona peças para a Vanilla Store, agora mais perto da sua loja. Explore uma curadoria com fotos próprias e descubra os fornecedores por trás das peças.</p>
        <div class="hero-actions"><a class="button" href="#planos">Conhecer os planos <span aria-hidden="true">↗</span></a><a class="login" href="#como-funciona">Como funciona</a></div>
        <p class="note">O catálogo é exclusivo para lojistas com e-mail confirmado e acesso ativo, liberado pela administração.</p>
      </section>
      <div class="value-strip"><span>Fotos próprias</span><span>Curadoria administrada</span><span>Contato direto com fornecedores</span></div>
      <section class="benefits" aria-label="O que você encontra">
        <article><h2>Curadoria de peças</h2><p>Fotos próprias e informações organizadas para facilitar sua pesquisa.</p></article>
        <article><h2>Busca por descrição ou foto</h2><p>Encontre peças do catálogo usando as referências que você já tem.</p></article>
        <article><h2>Conexão com fornecedores</h2><p>Na área exclusiva, descubra de quem é a peça e consulte os canais de contato.</p></article>
      </section>
      <section id="como-funciona" class="how">
        <div><p class="eyebrow">Da referência ao contato</p><h2>Mais clareza para montar<br>a seleção da sua loja.</h2><p>Pesquise uma peça, consulte as informações e converse com o fornecedor para confirmar as condições.</p></div>
        <ol><li><h3>Crie sua conta</h3><p>Cadastre seu e-mail e confirme o link enviado.</p></li><li><h3>Escolha seu período</h3><p>Combine o pagamento com a administração e acompanhe a liberação pela sua conta.</p></li><li><h3>Explore e faça suas conexões</h3><p>Com acesso ativo, consulte o catálogo e os contatos dos fornecedores. A negociação das peças acontece diretamente com eles.</p></li></ol>
      </section>
      <section id="planos" class="plans-section">
        <p class="eyebrow">Seu acesso à curadoria</p><h2>Escolha o tempo para explorar.</h2><p>Catálogo e buscas em todos os planos. No anual, você também recebe uma sessão individual de mentoria.</p>
        <div class="plans">
          <article v-for="(plan, key) in plans" :key="key" class="plan" :class="{ 'plan--featured': key === '90-days' }">
            <h3>{{ plan.name }}{{ plan.mentoring_minutes ? ' + mentoria' : '' }}</h3><p class="price">{{ money.format(plan.price_cents / 100) }}</p><p>Pagamento pelo período completo</p>
            <ul><li>Catálogo de peças e fornecedores</li><li>Busca por descrição e foto</li><li>Consulta aos contatos dos fornecedores</li><li v-if="plan.mentoring_minutes">Uma sessão individual de mentoria de {{ plan.mentoring_minutes }} minutos, com agendamento conforme disponibilidade</li></ul>
            <a class="button" href="/cadastro">Criar conta para começar</a>
          </article>
        </div>
        <p class="note">A criação da conta é gratuita. O catálogo exige acesso ativo após confirmação manual do pagamento. Renovação manual, sem cobrança automática.</p>
      </section>
      <section class="mentorship" aria-labelledby="mentorship-title">
        <div><p class="eyebrow">Incluída no plano de 1 ano</p><h2 id="mentorship-title">Um olhar mais próximo<br>para sua loja.</h2></div>
        <div><p>Uma sessão individual de 60 minutos com a curadora, focada na seleção de peças e fornecedores para sua loja.</p><p class="note">Agendamento conforme disponibilidade. Combine com a administração a data e as condições da sessão antes de contratar.</p><a class="login" href="#planos">Conhecer o plano anual</a></div>
      </section>
      <section class="questions" aria-labelledby="questions-title"><h2 id="questions-title">Antes de começar</h2>
        <details><summary>Estou comprando as peças pelo Vanilla Fornecedores?</summary><p>Você contrata acesso à curadoria. Preço, estoque, pedido e entrega das peças são combinados diretamente com o fornecedor.</p></details>
        <details><summary>Quando meu acesso é liberado?</summary><p>Após a confirmação do e-mail e do pagamento, a administração libera o período contratado. A situação e o vencimento aparecem em Minha conta.</p></details>
        <details><summary>O que acontece quando o período termina?</summary><p>Sua conta permanece disponível. Para voltar ao catálogo, solicite a renovação e aguarde a liberação do novo período.</p></details>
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
.brand { display: grid; justify-items: center; width: 190px; background: var(--color-brand-soft); border-radius: 8px; overflow: hidden; padding-bottom: 12px; }
.brand img { width: 190px; height: 82px; object-fit: cover; }
.brand span { text-transform: uppercase; font-size: .65rem; letter-spacing: .22em; }
.button { display: inline-flex; align-items: center; min-height: 48px; padding: 12px 24px; background: var(--color-primary); color: white; border-radius: var(--radius-control); font-weight: 700; }
.hero { padding: clamp(28px, 7vw, 96px); background: #f1e5e7; border-radius: 20px; }
h1 { max-width: 850px; margin-block: 20px; font-size: clamp(2.5rem, 6vw, 5rem); font-weight: 800; line-height: 1.05; letter-spacing: -.04em; }
.hero p { max-width: 650px; line-height: 1.6; }
.hero .button { margin-top: 28px; }
.hero { background: radial-gradient(ellipse at 95% 0%, #f5bda8 0%, transparent 55%), var(--color-brand-soft); }
h1 em { color: var(--color-primary); font-style: normal; }
.eyebrow { text-transform: uppercase; font-size: .8rem; letter-spacing: .12em; font-weight: 750; color: var(--color-primary); }
.hero-copy { font-size: 1.15rem; }
.hero-actions { display: flex; flex-wrap: wrap; align-items: baseline; gap: 16px; }
.hero-actions .button { gap: 24px; }
.value-strip { display: flex; flex-wrap: wrap; justify-content: center; gap: 20px 48px; padding: 24px; border-bottom: 1px solid var(--color-border); font-size: .875rem; font-weight: 600; }
.how { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; padding: 48px; border-radius: 20px; background: #282326; color: #fff; }
.how .eyebrow { color: #edbfc9; }.how h2 { margin-top: 16px; font-size: 2rem; }.how p { line-height: 1.6; }.how ol { display: grid; gap: 24px; list-style: decimal; padding-left: 24px; }.how li { padding-left: 10px; }.how h3 { font-weight: 700; margin-bottom: 6px; }
.plans-section { padding-block: 72px; text-align: center; scroll-margin-top: 24px; }.plans-section h2 { font-size: clamp(2rem, 4vw, 3rem); margin-top: 16px; }.plans { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-block: 36px; text-align: left; }
.plan { display: flex; flex-direction: column; padding: 28px; border: 1px solid var(--color-border); background: var(--color-surface); border-radius: 16px; }.plan--featured { border: 2px solid var(--color-primary); }.plan h3 { font-size: 1.25rem; font-weight: 700; }.price { font-size: 2.5rem; font-weight: 800; margin-top: 20px; }.plan > p:not(.price) { font-size: .875rem; color: var(--color-muted); }.plan ul { list-style: disc; padding-left: 20px; display: grid; gap: 12px; margin-block: 28px; }.plan .button { margin-top: auto; justify-content: center; text-align: center; }
.questions { max-width: 800px; margin: 0 auto 64px; }.questions details { border-bottom: 1px solid var(--color-border); padding: 20px 0; }.questions summary { cursor: pointer; font-weight: 650; }.questions p { margin-top: 16px; line-height: 1.6; color: var(--color-muted); }
.mentorship { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; padding: clamp(24px, 5vw, 48px); margin-bottom: 64px; background: #f1e5e7; border-radius: 20px; }
.mentorship h2 { margin-top: 14px; font-size: clamp(1.75rem, 3vw, 2.5rem); line-height: 1.15; }
.mentorship p { line-height: 1.6; }
@media(max-width:800px) { .mentorship { grid-template-columns: 1fr; gap: 20px; } }
@media(max-width:800px) { .how, .plans { grid-template-columns: 1fr; }.how { padding: 28px; gap: 28px; } }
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
