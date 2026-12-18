# BuscaModa Atacado — Especificação de produto, UX e desenvolvimento

- **Versão:** 0.2
- **Status:** especificação de partida para desenvolvimento assistido por IA; não representa um produto já validado.
- **Idioma do produto:** português do Brasil (pt-BR).
- **Mercado inicial:** pequenas lojas de moda feminina que compram no atacado no Brasil.
- **Nome e identidade:** BuscaModa Atacado, provisórios.
- **Referências:** planejamento de produto v0.1 e mockup de resultados aprovado pelo idealizador.

## 0. Instruções para a LLM/agente de desenvolvimento

Você atuará como engenheiro de software full stack e colaborará incrementalmente no desenvolvimento do BuscaModa Atacado.

1. Leia esta especificação integralmente e inspecione o repositório antes de propor código. Se houver `AGENTS.md`, `CLAUDE.md` ou convenções locais, respeite-as. Não reestruture código existente sem justificar.
2. Antes de implementar, apresente um plano curto da tarefa atual: escopo, arquivos afetados, decisões, dependências, testes e critérios de aceite. Identifique lacunas que realmente bloqueiam a implementação; não invente requisitos comerciais.
3. Trabalhe por incrementos do backlog (§17), não tente construir todas as funcionalidades de uma vez. Priorize P0. Nunca introduza pagamentos, carrinho ou checkout no MVP.
4. Use uma arquitetura proporcional: monólito modular, separação de responsabilidades, SOLID, testes automatizados. Crie interfaces apenas nos pontos de variação concretos; não imponha repositório e DTO para cada CRUD de forma mecânica.
5. Preserve as regras de negócio e a UX aprovadas. Não copie outros sites, seus logotipos, fotos, textos ou identidades proprietárias. Utilize padrões familiares de e-commerce e o design próprio descrito neste arquivo.
6. Dados reais de terceiros dependem de autorização. Desenvolva localmente com fixtures fictícias e imagens próprias/licenciadas. Nunca publique fotos de pesquisa nem simule aprovação de fornecedor.
7. Confira documentação oficial e compatibilidade das versões instaladas antes de escolher dependências. Não invente comandos, métodos ou bibliotecas. Registre decisões relevantes em ADRs.
8. Não armazene chaves ou senhas no Git, não execute ações destrutivas em ambientes reais e não publique serviços externos sem autorização. Use `.env.example` sem segredos.
9. Execute testes/lint/build quando o ambiente permitir. Informe o que realmente foi executado, falhas e riscos pendentes; não declare sucesso sem evidência.
10. Atualize README, OpenAPI, migrations, seeds, ADRs e status do backlog conforme as mudanças. Entregue alterações pequenas, revisáveis e com instruções de execução.
11. Se o escopo mudar, proponha a alteração e mantenha esta especificação atualizada. Diferencie requisito aprovado, decisão técnica proposta e hipótese de negócio.

**Primeira tarefa sugerida:** implementar somente EP02 (fundação do projeto), após o responsável aprovar a estratégia de catálogo e validação de EP01. Se o projeto já existir, faça diagnóstico e adapte EP02 à base existente.

---

## 1. Visão, problema e proposta de valor

Nome público atual: **Vanilla Fornecedores**, com assinatura “Curadoria de moda para lojistas, por Vanilla Store”. Consulte a [direção de identidade](identidade-vanilla.md). BuscaModa permanece como referência histórica da base técnica.

> Direção atual do produto: catálogo de fornecedores com acesso pago para lojistas, mantido exclusivamente pela administradora, com fotos próprias. A nova sequência EP10–EP14 e as decisões propostas estão no [plano de catálogo por assinatura](plano-catalogo-assinantes.md). Os trechos abaixo sobre busca pública, conta opcional e monetização futura descrevem a proposta anterior e serão adequados nas entregas correspondentes.

O produto é um buscador e comparador de ofertas de moda no atacado, não um marketplace transacional. Seu diferencial é ajudar uma lojista que já conhece ou possui uma peça a localizar modelos iguais ou visualmente parecidos em diferentes fornecedores, comparar condições comerciais e iniciar contato direto.

**Problema central:** uma roupa vendeu bem, mas o fornecedor deixou de disponibilizá-la. Encontrar a mesma mercadoria ou alternativa envolve consultar múltiplos catálogos, redes sociais e WhatsApp.

**Proposta de valor:** encontre a peça que você procura ou modelos semelhantes no atacado, compare preço e pedido mínimo e fale diretamente com o fornecedor.

### Público e personas

- **Lojista:** revende moda feminina via Instagram, WhatsApp e e-commerce; usa predominantemente celular; precisa repor mercadoria e avaliar condições rapidamente.
- **Fornecedor:** confecção ou atacadista com catálogo, estoque e interesse em novos contatos comerciais; precisa autorizar uso do catálogo e mantê-lo atualizado.
- **Administrador:** responsável pela curadoria, validação de fornecedores, ingestão, denúncias e saúde da operação.

A Store Vanilla é uma potencial loja-piloto. Não presumir que ela ou qualquer fornecedor aceitou participar.

### Diferenciação e validação

Investigar alternativas como ZAX, BrasApp, Portal Brás e buscadores visuais genéricos. Não assumir exclusividade da proposta. Comparar cobertura, relevância, origem atacadista, atualização e facilidade de entrar em contato.

Antes de escalar: entrevistar 15–20 lojistas, testar 30 fotos reais autorizadas manualmente, negociar participação com 5–10 fornecedores. Metas iniciais propostas: 10 lojistas relatando dor recorrente; 5 lojistas e 5 fornecedores dispostos a testar; 60% das buscas manuais com alternativa útil. Caso catálogo autorizado ou demanda sejam insuficientes, pausar e repensar o produto.

### Princípios

- Descoberta e reposição antes de gestão e transação.
- Busca pública sem barreira de cadastro.
- Informação comercial transparente e atualizada.
- Relevância antes de monetização.
- Interface reconhecível para quem compra moda online.
- Não confundir semelhança visual com identidade de SKU ou garantia de estoque.

## 2. Escopo e prioridades

| Prioridade | Capacidade | Entrega |
|---|---|---|
| P0 | Home e navegação | Busca textual e por foto, categorias, descoberta de fornecedores |
| P0 | Catálogo | Cadastro administrativo, oferta, fotos, categorias, importação CSV, expiração |
| P0 | Busca textual | Termos, filtros, ordenação e paginação |
| P0 | Busca visual | Upload, preview, embeddings, relevância, filtros, resultados e fallback textual |
| P0 | Comparação | Preço unitário, quantidade mínima, região, atualização e disponibilidade informada |
| P0 | Detalhes | Página de oferta e perfil do fornecedor, contato oficial e ofertas relacionadas |
| P0 | Administração | Login, autorização, moderação, importação, auditoria, revisão de dados e jobs |
| P0 | Feedback | Utilidade da busca e denúncia de informação incorreta |
| P0 | Operação | CI, testes, logs, métricas, backups, privacy by design |
| P1 | Conta da lojista | Login opcional, favoritos persistentes e histórico |
| P1 | Alerta de reposição | Notificação quando condição/oferta mudar; opt-in |
| P1 | Portal do fornecedor | Cadastro e atualização próprios, sujeitos a moderação |
| P2 | Monetização | AdSense, destaque patrocinado sinalizado, plano premium |
| P2 | Integrações | APIs oficiais, feeds autorizados, personalização e ferramentas comerciais |

**Fora do escopo inicial:** carrinho, checkout, pagamentos, comissão transacional automatizada, logística, ERP, gestão financeira, app nativo, scraping indiscriminado, chat interno, ranking pago não identificado, treinamento próprio de IA e microsserviços de negócio. Nenhuma funcionalidade fora do P0 deve atrasar o piloto.

## 3. Jornada e fluxos de uso

### 3.1 Busca por descrição

1. Visitante acessa a home sem autenticação.
2. Digita, por exemplo, “regata linho bege” e envia.
3. Sistema retorna ofertas disponíveis no catálogo, com correspondência textual.
4. Lojista aplica categoria, região, preço e pedido mínimo; pode ordenar.
5. Abre a oferta, verifica condições e clica em “Ver fornecedor” ou “Falar com fornecedor”.
6. Sistema registra eventos de forma mínima e oferece feedback de utilidade.

### 3.2 Busca por foto (jornada principal)

1. Clica no ícone de câmera ou no CTA “Pesquisar por foto”; abre modal.
2. Seleciona arquivo, visualiza preview e pode substituir/remover. Em mobile, permitir escolher câmera ou galeria quando o navegador suportar.
3. Envia e recebe estado de processamento. Não bloquear toda a interface.
4. Sistema valida, normaliza e gera embedding; busca ofertas semelhantes no catálogo autorizado.
5. Mostra thumbnail da consulta e “Trocar foto”, filtros comerciais, resultados ordenados por relevância.
6. Exibe aviso discreto: “As peças podem ser semelhantes, não necessariamente idênticas. Confirme as condições com o fornecedor.”
7. Se não houver resultados relevantes, sugerir termos, outras categorias ou relaxar filtros; não inventar ofertas.
8. A lojista verifica o fornecedor e contata pelo canal oficial. A foto não integra o catálogo nem é reutilizada no treinamento.

### 3.3 Ingestão e moderação

1. Admin cria fornecedor e registra autorização, origem e canal oficial.
2. Adiciona oferta manualmente ou importa CSV e fotos autorizadas.
3. Backend valida dados, mostra relatório de erros e permite corrigir/reprocessar.
4. Jobs de indexação geram embeddings para novas fotos ou fotos alteradas.
5. Somente ofertas ativas e aprovadas ficam públicas. Falha no embedding não impede busca textual de uma oferta válida.
6. Atualização periódica diferencia preço informado, disponibilidade e data de confirmação; admin desativa ofertas vencidas ou denunciadas.

## 4. Design e identidade visual (referência aprovada)

![Mockup aprovado da página de resultados por imagem](./layout-buscamoda.png)

Use o arquivo PNG acima como referência visual, não como imagem de fundo da aplicação. Se indisponível, siga a descrição autocontida a seguir. Recrie a tela em componentes reais, responsivos e acessíveis. Fotos, fornecedores, valores e estoque da imagem são demonstrações fictícias.

### 4.1 Direção de arte

Visual de loja de moda feminina/marketplace moderno, familiar e comercial. Evitar estética de painel SaaS na área pública: sem navegação lateral global, KPIs, ícones decorativos, textos excessivos, gradientes chamativos ou excesso de sombras. O catálogo deve ser protagonista. O admin terá UI própria mais densa e operacional, consistente nas cores.

- Wordmark próprio: **buscamoda** em letras minúsculas, negrito, pequeno ícone de lupa vinho à esquerda; abaixo, **ATACADO** em caixa alta com espaçamento entre letras.
- Fundo off-white quente, superfícies brancas, texto carvão e vinho suave como cor principal.
- Fotografias verticais realistas de roupas; preferir imagens de catálogo autorizadas, não aplicar filtros que alterem o produto.
- Layout de referência desktop: 1536 px de largura, cabeçalho, menu horizontal, área de consulta, filtros à esquerda e quatro cards por linha.
- Evitar banners e elementos promocionais sem função; reservar espaço comercial somente quando houver monetização real.

### 4.2 Design tokens propostos

| Token | Valor inicial | Aplicação |
|---|---|---|
| `--color-primary` | `#8D3449` | CTA, preço, ícones ativos |
| `--color-primary-hover` | `#70283B` | Hover de CTA |
| `--color-bg` | `#FAF8F7` | Fundo público |
| `--color-surface` | `#FFFFFF` | Cards e painéis |
| `--color-text` | `#212121` | Texto principal |
| `--color-muted` | `#646464` | Metadados |
| `--color-border` | `#E4E1E0` | Limites sutis |
| `--color-success` | `#166534` | Estado positivo confirmado |
| `--color-warning` | `#92400E` | Informação vencida/incerta |
| `--color-error` | `#B91C1C` | Erro de validação |
| `--radius-card` | `8px` | Cards, painéis |
| `--radius-control` | `6px` | Inputs e botões |

Fonte: Inter ou pilha sans-serif de sistema, com fonte licenciada/self-hosted quando usada. Corpo 14–16 px; título de página 32–36 desktop / 24–28 mobile; preço 22–26 desktop / 18–20 mobile; metadados 13–14; botões 14–16. Escala de espaço 4, 8, 12, 16, 24, 32, 48 px. Use contraste adequado, foco visível, alvos de toque de pelo menos 44 px quando possível e sem depender exclusivamente de cor.

### 4.3 Página de resultados — composição desktop

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ buscamoda ATACADO    [ Buscar peças, modelos ou fornecedores  📷 | Buscar ]  │
│                                                          Favoritos*  Entrar* │
├──────────────────────────────────────────────────────────────────────────────┤
│ Todas as peças | Blusas | Vestidos | Conjuntos | Calças | Moda fitness      │
│                                                             | Fornecedores   │
├──────────────────────────────────────────────────────────────────────────────┤
│ Resultados por imagem      [miniatura | Sua imagem / Trocar foto]           │
│ Compare modelos semelhantes no atacado                [Mais relevantes ▾]   │
├──────────────────┬───────────────────────────────────────────────────────────┤
│ Filtros          │  [Foto]      [Foto]      [Foto]      [Foto]               │
│ Categoria        │  Nome       Nome        Nome        Nome                  │
│ □ Blusas         │  R$/peça    R$/peça     R$/peça     R$/peça               │
│ □ Croppeds       │  Fornecedor Fornecedor  Fornecedor  Fornecedor            │
│ Preço por peça   │  Mín. peças Mín. peças  Mín. peças  Mín. peças            │
│ [mín] — [máx]    │  Atualizado Atualizado  Atualizado  Atualizado            │
│ Pedido mínimo    │  [Ver fornecedor] (em todos os cards)                    │
│ Região           ├───────────────────────────────────────────────────────────┤
│ [Limpar filtros] │  [Foto]      [Foto]      [Foto]      [Foto]               │
│                  │                           [Carregar mais / paginação]    │
└──────────────────┴───────────────────────────────────────────────────────────┘
* Favoritos e conta de lojista são P1: ocultar em P0 se ainda não implementados.
```

Cabeçalho branco/off-white de aproximadamente 80 px; logo à esquerda, busca longa no centro, ações à direita. Menu de categorias de 48–52 px, com categoria ativa vinho e sublinhado. Área central fluida até ~1440–1600 px, padding lateral 24–32 px. Filtros de 240–272 px, gap 16 px. Grid de 4 colunas no desktop amplo, 3 no desktop estreito, 2 no tablet/mobile. Evitar altura fixa do conteúdo textual que cause cortes; alinhar CTA ao fundo.

Card:
- Foto proporção 4:5 ou 3:4, com `object-fit: cover`, cantos superiores 8 px; evitar corte da peça principal; placeholder shimmer durante carregamento.
- Coração no canto superior direito somente quando favoritos estiverem disponíveis (P1).
- Rótulo “Visual semelhante” quando aplicável. Não mostrar percentuais como certeza de identidade.
- Título até duas linhas; preço destacado + unidade “/ peça”; moeda BRL.
- Fornecedor, região, pedido mínimo, data de atualização.
- CTA “Ver fornecedor” em largura total. O card/detalhe deve permitir inspecionar a peça sem abrir contato externo automaticamente.
- Sem selos de desconto, estrelas, estoque falso ou botão “Comprar”.

### 4.4 Responsividade

| Largura | Padrão |
|---|---|
| >= 1280 px | 4 cards, filtros fixos à esquerda, cabeçalho completo |
| 1024–1279 px | 3 cards, filtros laterais compactos |
| 768–1023 px | 2–3 cards conforme largura útil; filtros em painel/drawer |
| < 768 px | 2 cards, menu de categorias rolável, busca em linha própria, filtros e ordenação em botões, drawer com aplicar/limpar |

Em telas muito estreitas, permitir 1 coluna se não couber preço e CTA. Testar 360, 390, 768, 1024 e 1440 px. Drawer deve fechar por botão, Escape e clique externo, devolver foco ao acionador e impedir scroll de fundo. Não usar scroll horizontal na página. Implementar sticky search/header somente se não reduzir excessivamente a área de conteúdo.

### 4.5 Telas públicas e seus estados

| Rota | Tela e composição | Prioridade |
|---|---|---|
| `/` | Header igual aos resultados; hero compacto com “Encontre peças no atacado”, campo e CTA “Pesquisar por foto”; categorias com foto; ofertas recentes reais; seção “Como funciona” em 3 passos; rodapé | P0 |
| `/busca` | Resultados por texto/imagem, filtros, ordenação, miniatura de consulta, total quando calculável, grid, paginação, feedback | P0 |
| `/categorias/:slug` | Breadcrumb, nome e descrição útil da categoria, filtros e ofertas | P0 |
| `/ofertas/:slug` | Breadcrumb, galeria, título, preço, pedido mínimo, atualização, atributos, região, aviso de confirmação, fornecedor, CTA de contato oficial e similares | P0 |
| `/fornecedores` | Busca por nome/região/categoria; lista compacta de fornecedores ativos; link para perfil | P0 |
| `/fornecedores/:slug` | Identificação, descrição, região, canais autorizados, condições gerais e ofertas do fornecedor | P0 |
| `/seja-fornecedor` | Benefício, dados de contato/parceria; formulário simples ou canal oficial de adesão, sem prometer resultado | P0 |
| `/privacidade`, `/termos`, `/contato` | Documentos e canais reais, com revisão antes de publicar | P0 |
| `/favoritos`, `/conta`, `/entrar` | Favoritos, histórico e perfil da lojista; autenticação opcional | P1 |

Home, detalhes e perfil são propostas a detalhar com a mesma identidade; somente a tela de resultados teve mockup aprovado.

**Estados obrigatórios:** carregando, carregado, vazio, sem conexão, erro de API, upload inválido, processamento da foto, busca expirada, oferta desativada, fornecedor indisponível, imagem quebrada. Não deixar tela em branco. Mensagens em pt-BR, ações explícitas (tentar novamente, limpar filtros, trocar imagem). Erros não expõem stack traces.

### 4.6 Componentes reutilizáveis

`AppHeader`, `CategoryNav`, `SearchBar`, `ImageSearchDialog`, `QueryImagePreview`, `FilterPanel`, `FilterDrawer`, `SortSelect`, `OfferCard`, `OfferGrid`, `PriceDisplay`, `FreshnessLabel`, `SupplierSummary`, `ContactButton`, `Pagination`, `EmptyState`, `SkeletonCard`, `SearchFeedback`, `ReportOfferDialog`, `AppFooter`.

Componente de card deve aceitar objeto tipado, não realizar fetch individual, não depender de estado global e não duplicar regra de negócio. Estados da busca/filters devem ser compartilháveis via URL na busca textual, mas imagem de consulta privada nunca deve aparecer em URL pública. Evitar inventar funcionalidades a partir do mockup.

### 4.7 Área administrativa

Namespace `/admin`, autenticação separada da experiência pública, menu lateral (Visão geral, Fornecedores, Ofertas, Categorias, Importações, Indexação, Denúncias, Usuários, Auditoria). Preferir tabela com busca, filtros, paginação, ações explícitas, confirmação de desativação e detalhes. Upload com validação e preview. Formulários com mensagens por campo; tabela de importação com total, válidos, inválidos, atualizados, status e arquivo de erros. Não exibir imagens privadas pesquisadas por visitantes.

## 5. Regras de negócio

- **RN01:** uma oferta pertence a um fornecedor e a uma categoria principal. O mesmo modelo em fornecedores diferentes é registrado como ofertas independentes.
- **RN02:** preço unitário em centavos inteiros BRL. Pedido mínimo em unidades inteiras positivas. Preço e mínimo desconhecidos devem ser representados como nulos e exibidos “Consultar fornecedor”, não R$ 0. Distinguir preço por peça de valor de kit/grade; oferta sem preço unitário comparável não entra na ordenação por preço como zero.
- **RN03:** oferta pública exige fornecedor ativo/autorizado, status publicado, título, uma foto autorizada e categoria. Para estoque, usar disponibilidade informada pelo fornecedor: disponível, indisponível ou não confirmada. Não inferir estoque a partir de clique.
- **RN04:** `observed_at` registra atualização informada; `last_confirmed_at` registra última confirmação; `expires_at` define prazo de exibição. Hipótese: após 7 dias sem confirmação sinalizar; após 30 dias ocultar. Permitir política por fornecedor. Não tratar “Atualizado hoje” como confirmação se não houver timestamp correspondente.
- **RN05:** oferta expirada/desativada não aparece em buscas públicas nem similares. Link antigo deve exibir status indisponível (ou 404/410 conforme estratégia de indexação), com alternativas legítimas.
- **RN06:** busca pública por imagem não requer cadastro. Envio de foto não autoriza seu uso comercial ou treinamento. IDs de busca privados e de alta entropia são vinculados à sessão/token de consulta.
- **RN07:** somente imagens com origem/autorização registrada entram no catálogo. Retirada de autorização implica despublicação, remoção do índice e limpeza segura de mídia conforme política.
- **RN08:** comparação visual não implica produto idêntico. Nenhum score vetorial deve ser exibido como probabilidade de igualdade.
- **RN09:** contato redireciona ao canal oficial informado e autorizado. O sistema registra clique, não venda, sem transmitir dados privados da lojista.
- **RN10:** denúncia não altera publicação automaticamente; entra em moderação com priorização e trilha de auditoria.
- **RN11:** importação idempotente por fornecedor + SKU externo. Se SKU não existir, gerar identificador interno estável e documentar política de mapeamento; não deduplicar fornecedores distintos por foto.
- **RN12:** alteração de foto cria novo checksum e reindexação. Modelos/versionamentos de embeddings não podem ser comparados entre si.
- **RN13:** ranking orgânico não é manipulado por pagamento. Eventuais espaços patrocinados devem ser separados e sinalizados.
- **RN14:** nenhum estoque, condição, avaliação ou verificação fictícia deve ser publicado no ambiente real.
- **RN15:** filtros combinam AND entre grupos (categoria, região, faixa de preço, mínimo) e OR dentro de multiseleções quando aplicável. “Até 6 peças” significa pedido mínimo exigido <= 6. Valores desconhecidos ficam fora de filtros numéricos, com comunicação clara.

## 6. Stack e arquitetura de referência

Decisões técnicas propostas, ajustáveis após inspeção do ambiente. A escolha exata das versões deve acompanhar a compatibilidade entre runtime, dependências e infraestrutura.

| Camada | Proposta | Motivo |
|---|---|---|
| Backend | PHP + Laravel (versão estável compatível; ponto de partida Laravel 12) | Experiência do responsável, regras, API, filas, administração |
| Frontend | Vue 3 + TypeScript + Vite + Tailwind CSS | Componentes reutilizáveis, layout responsivo |
| Renderização | Laravel + Inertia/Vue com SSR para páginas públicas ou estratégia híbrida comprovada | SEO sem manter dois serviços de negócio; evitar SPA pura em páginas indexáveis |
| Banco | PostgreSQL + pgvector | Relacional e similaridade vetorial |
| Busca textual | PostgreSQL full-text + normalização pt-BR; trigram se disponível e útil | Evitar serviço de busca extra no início |
| Fila/cache | Redis + Laravel Queue | Jobs de ingestão/indexação, cache e rate limit |
| Inferência visual | Python worker/serviço privado; OpenCLIP/CLIP como candidato | Embeddings multimodais pré-treinados; avaliar qualidade/licença/custo |
| Armazenamento | S3 compatível (MinIO em dev opcional) | Segregar catálogo público e consultas temporárias |
| Infra | Docker Compose local, Nginx, PHP-FPM, workers | Deploy reproduzível e baixo custo |
| Qualidade | PHPUnit/Pest (escolher um padrão), PHPStan/Larastan, Pint, ESLint, TypeScript, Vitest, Playwright | Confiabilidade e revisão |
| Controle | Git/GitHub, CI por PR | Incrementos pequenos, verificação automática |

**Arquitetura escolhida:** monólito modular para negócio, com um componente de inferência visual isolado tecnicamente. Backend é a autoridade para regras de publicação e autorização. Frontend não acessa Redis, banco, storage privado ou serviço de inferência diretamente.

```mermaid
flowchart LR
    Browser["Navegador / Vue"] --> Laravel["Laravel / Web + REST"]
    Admin["Admin"] --> Laravel
    Laravel --> DB[("PostgreSQL + pgvector")]
    Laravel --> Storage[("Storage de catálogo e consultas")]
    Laravel --> Queue[("Redis / filas")]
    Queue --> Worker["Worker Laravel"]
    Worker --> Vision["Inferência Python privada"]
    Worker --> Storage
    Worker --> DB
    Laravel --> Contact["Canal oficial do fornecedor"]
```

Fluxos: (a) importação → validação → armazenamento → job → embedding → índice; (b) busca → validação → embedding da consulta → consulta vetorial/SQL → ranking → resultados. Laravel worker chama inferência Python por contrato interno autenticado, com timeout e payload mínimo. Nunca expor inferência publicamente. Se indisponível, não derrubar a busca textual.

### 6.1 Organização de repositório proposta

```text
buscamoda/
  app/
    Modules/
      Catalog/       # Offer, Category, ProductImage, publication
      Supplier/      # Supplier, authorization, contact
      Search/        # Search queries, filters, rank, feedback
      Ingestion/     # Catalog imports and indexing jobs
      Identity/      # Admin authentication and authorization
      Analytics/     # Minimal events and reporting
    Http/            # Shared middleware, web/API integration
    Providers/
  resources/js/
    pages/
      public/
      admin/
    components/
      ui/
      catalog/
      search/
      supplier/
    composables/
    types/
    layouts/
  resources/css/
  routes/
    web.php
    api.php
  database/
    migrations/
    factories/
    seeders/
  tests/
    Unit/
    Feature/
  services/
    vision/         # Python service, tests, dependency lock, Dockerfile
  infra/
    nginx/
    docker/
  docs/
    adr/
    openapi.yaml
    PROJECT_SPEC.md
    layout-buscamoda.png
  docker-compose.yml
  .env.example
  README.md
```

Para módulos que realmente tenham regras, usar subpastas `Domain/`, `Application/`, `Infrastructure/`, `Presentation/`. Respeitar a autoload PSR-4 e convenções Laravel. CRUD trivial pode usar Form Request, Action/Service, Model, Policy e Resource; use cases maiores merecem isolamento.

Contratos com benefício concreto:
- `EmbeddingProvider`: `embedImage(ImageInput): EmbeddingResult`; abstrai implementação local/API e permite fake em testes.
- `ProductSearchRepository`: consulta textual/vetorial e filtros tipados; implementação PostgreSQL.
- `CatalogImporter`: lê fonte autorizada, retorna lote validado; começar CSV, futuras APIs via implementações.
- `Clock` para regras de expiração se necessário aos testes; não criar abstração para cada função do framework.

Use cases: `PublishOffer`, `ImportCatalog`, `IndexOfferImage`, `SearchOffersByText`, `SearchOffersByImage`, `ExpireStaleOffers`, `TrackSupplierContact`, `ReportOffer`. Controllers single-action quando facilitar, dependências via container; Form Request valida entrada, Application coordena, Infrastructure implementa I/O.

## 7. Modelagem de dados

Convenções: chaves primárias UUID/ULID ou bigint conforme padrão escolhido (IDs públicos opacos quando necessário); slugs únicos para páginas públicas; timestamps UTC armazenados e formatados pt-BR na exibição; FK, constraints e índices em migrations. Não usar float para dinheiro.

| Tabela | Campos essenciais e relacionamentos |
|---|---|
| `users` | id, name, email único, password hash, role/admin permissions, timestamps |
| `suppliers` | id, name, slug único, description, city, state, neighborhood, contact_type, official_contact, status, authorization_status, authorization_reference privada, authorized_at, authorization_expires_at, verified_at |
| `categories` | id, name, slug único, parent_id opcional, active, sort_order |
| `offers` | id, supplier_id FK, category_id FK, external_sku, slug único, title, description, color, material, size_info, unit_price_cents nullable, currency BRL, min_order_qty nullable, availability, status, source_url, observed_at, last_confirmed_at, expires_at, timestamps |
| `offer_images` | id, offer_id FK, object_key, checksum, mime, width, height, sort_order, origin, authorized_at |
| `image_embeddings` | id, image_id FK, image_checksum, model_key, model_version, vector(dimensão do checkpoint), status, error_code, indexed_at |
| `catalog_imports` | id, supplier_id FK, uploader_id FK, source_type, storage_key, idempotency_key, status, totals, error_report_key, started_at, completed_at |
| `search_requests` | id público aleatório, owner_hash da sessão, status, temporary_object_key nullable, model_key, model_version, vetor temporário, expires_at, timestamps |
| `search_events` | id, search_id opcional, event_name, duration_ms, result_count, offer_id opcional, minimal filters/metadata, created_at |
| `feedback` | id, search_id opcional, offer_id opcional, type/useful, reason_code, message opcional, moderation_status |
| `audit_logs` | id, actor_id, action, entity_type/id, redacted_changes, created_at |
| `favorites` P1 | user_id FK, offer_id FK, timestamps; UNIQUE(user_id, offer_id) |
| `restock_alerts` P1 | user_id, offer/saved search reference, enabled, last_notified_at, timestamps |

Índices:
- `offers(supplier_id, external_sku)` único para SKU não nulo; `offers(category_id, status)`, `offers(status, expires_at)`, `offers(unit_price_cents)`, `suppliers(state, city, status)`.
- Índice de busca textual sobre título/descrição normalizados; validar stemming e acentuação.
- `image_embeddings(image_id, model_key, model_version)` único.
- A fila controla o processamento dos embeddings. O banco persiste os resultados `ready` e `failed`. Um resultado fica desatualizado quando o checksum diverge da foto atual. As consultas também exigem a versão do modelo solicitada e a elegibilidade vigente da imagem.
- Começar busca vetorial exata com dataset pequeno; medir antes de criar HNSW/IVFFlat. Se usar índice aproximado com filtros, testar recall e candidatos suficientes.
- Separar dados temporários da consulta e métricas duráveis; expiração apaga objetos temporários e resultados associados.

Relacionamentos: Supplier 1:N Offer; Category 1:N Offer; Offer 1:N OfferImage; OfferImage 1:N Embedding por versão; Supplier 1:N CatalogImport. Não criar uma entidade global “produto idêntico” sem fonte confiável de identificação. Futuramente, produto canônico pode agrupar ofertas com evidência de equivalência.

O catálogo usa IDs internos bigint e slugs para as páginas públicas. `authorization_expires_at` é opcional e registra o fim da vigência quando informado. A publicação registra a confirmação explícita das condições, com vencimento inicial em 30 dias configuráveis. Uma consulta de elegibilidade central exclui ofertas vencidas e ofertas sem fornecedor, categoria e mídia elegíveis. O arquivamento administrativo preserva os registros relacionados. A remoção de arquivos privados mantém uma fila de novas tentativas quando o armazenamento falha.

Estados mínimos:
- fornecedor: `draft | active | suspended | archived`
- autorização: `pending | authorized | revoked`
- oferta: `draft | published | paused | archived`
- disponibilidade: `available | unavailable | unknown`
- importação: `pending | processing | completed | partial | failed`
- embedding: `pending | processing | ready | failed | stale`
- consulta: `pending | processing | completed | failed | expired`

## 8. API REST inicial

Prefixo `/api/v1`. Documentar em OpenAPI antes ou durante a implementação. JSON UTF-8; recursos paginados; preço em centavos; timestamp ISO 8601. Public endpoints sem autenticação quando cabível e sujeitos a rate limit. Admin protegido por autenticação e policies. No mesmo domínio, autenticação de sessão/CSRF para web; se precisar de API cross-origin, avaliar Sanctum e CORS explicitamente. Evitar JWT sem necessidade.

| Método | Rota | Finalidade |
|---|---|---|
| GET | `/categories` | Categorias públicas ativas |
| GET | `/search?q=...` | Pesquisa textual/catálogo com filtros |
| POST | `/search/image` | Consulta por imagem multipart |
| GET | `/search/{id}` | Status e resultados de busca visual privada; filtros e paginação |
| GET | `/offers/{slug}` | Detalhes publicados e fornecedor |
| GET | `/offers/{slug}/similar` | Similares de uma oferta pública |
| GET | `/suppliers` | Diretório de fornecedores |
| GET | `/suppliers/{slug}` | Perfil público |
| GET | `/suppliers/{slug}/offers` | Ofertas publicadas do fornecedor |
| POST | `/events/contact` | Registra clique; retorno rápido, sem bloquear redirecionamento |
| POST | `/feedback` | Utilidade / denúncia |
| POST | `/admin/imports` | Importação autorizada |
| GET | `/admin/imports/{id}` | Estado e resumo dos erros |
| GET/POST/PATCH | `/admin/suppliers`, `/admin/offers`, `/admin/categories` | CRUD administrativo e transições, rotas de detalhe explícitas |
| GET/PATCH | `/admin/reports` | Lista/revisão de denúncias |
| GET | `/admin/indexing` | Monitoramento dos jobs |

### 8.1 Parâmetros de busca

`q`, `category[]`, `state[]`, `city[]`, `neighborhood[]`, `price_min_cents`, `price_max_cents`, `max_min_order_qty`, `availability`, `sort=relevance|price_asc|price_desc|recent`, `page`, `per_page`. Default de 24 ofertas por página; máximo proposto 48. Limites de texto, filtros e paginação validados; não aceitar SQL/colunas arbitrárias. Ordenação estável com ID como desempate.

### 8.2 Exemplo fictício de resposta de oferta

```json
{
  "data": {
    "id": "demo-offer-001",
    "slug": "regata-linho-natural-demo",
    "title": "Regata linho natural",
    "unit_price_cents": 3490,
    "currency": "BRL",
    "min_order_qty": 6,
    "availability": "unknown",
    "last_confirmed_at": "2026-12-16T12:00:00Z",
    "visual_match": "similar",
    "images": [{"url": "/demo/regata-linho.webp", "alt": "Regata bege sem mangas"}],
    "supplier": {"slug": "luma-atacado-demo", "name": "Luma Atacado (demo)", "city": "São Paulo", "state": "SP", "neighborhood": "Brás"}
  }
}
```

Exemplo de resposta de lista: `{"data":[...],"meta":{"page":1,"per_page":24,"total":42},"links":{"next":"..."}}`. Se total não for viável, usar indicação de próxima página sem número fictício.

### 8.3 Busca por imagem assíncrona

Request: `POST /api/v1/search/image` com campo `image` em multipart. Validar e responder `202 Accepted` com `{"data":{"id":"opaque-id","status":"pending","expires_at":"..."}}`. Frontend consulta status com backoff moderado (ex.: inicial 1 s, depois 2–3 s, limite de tempo). Ao concluir, retorna `status: completed` e offers paginadas, sem expor URL privada da imagem. Preservar preview local enquanto a sessão estiver ativa. Em caso de falha, apresentar fallback textual. Respostas `410` para busca expirada e `404` para inacessível; não revelar existência de busca de outro usuário.

### 8.4 Erros e contratos internos

HTTP 400 entrada inválida geral, 401 não autenticado, 403 sem permissão, 404 não encontrado, 410 expiração quando aplicável, 422 validação, 429 limite, 503 indisponibilidade. Exemplo: `{"message":"O formato da imagem não é aceito.","errors":{"image":["Envie JPEG, PNG ou WebP."]},"code":"INVALID_IMAGE"}`. Nunca retornar detalhes de exceção em produção. Padronizar request ID para diagnóstico.

Inferência privada: contrato versionado entre Laravel worker e Python, por exemplo `POST /internal/v1/embeddings/image` com bytes normalizados e metadados mínimos; retorna `model_key`, `model_version`, `dimension`, `vector`. Autenticação interna, timeout, retries limitados, limites de tamanho. Não aceitar URL arbitrária fornecida por visitante (prevenir SSRF). Health check separado de readiness do modelo.

## 9. Busca visual e modelo de IA

### 9.1 Conceito

Embedding é um vetor numérico que representa conteúdo visual. O modelo mapeia a imagem da consulta e imagens do catálogo para o mesmo espaço; a distância entre vetores ajuda a recuperar peças visualmente próximas. Não usar LLM de texto como mecanismo primário de comparação visual.

### 9.2 Pipeline

1. Validar origem da foto (catálogo autorizado ou consulta temporária).
2. Limitar bytes e pixels; validar assinatura real; decodificar com biblioteca segura, remover EXIF e regravar em formato permitido.
3. Pré-processar conforme modelo escolhido, preservando a peça. Sugestão futura: recorte do produto quando avaliação demonstrar benefício.
4. Gerar embedding com checkpoint e versão fixados, normalizar se a métrica/modelo exigir, validar dimensão e valores finitos.
5. Armazenar embedding de catálogo; consultas temporárias não devem integrar índice público.
6. Consultar candidatos publicados e válidos, respeitando filtros. Recuperar mais candidatos que o tamanho da página quando necessário para ranking.
7. Agrupar imagens da mesma oferta para não duplicar cards (usar melhor distância por oferta).
8. Combinar visual, texto/contexto e atualização em ranking; usar um limiar calibrado pelos testes para “visual semelhante”. Não inventar match para catálogo insuficiente.
9. Retornar condições comerciais, sem vender a distância cosseno como probabilidade.

Modelo candidato OpenCLIP/CLIP pré-treinado; comparar alternativas e licenças antes do deploy. Dimensão definida pelo checkpoint escolhido, não hardcode arbitrário. Preparar reindexação por versão; nunca misturar vetores incompatíveis. Comparar CPU e eventual GPU/API com benchmark.

### 9.3 Busca textual e ranking

PostgreSQL inicialmente: correspondência textual normalizada para português, prefixos/trigram quando útil, categoria e descrição. Priorizar título e termos específicos. Sinônimos/acentos devem ser avaliados, não inventados em massa. Para busca visual, similaridade é fator primário, atualização e texto opcionais como desempate ou re-ranking calibrado. Ordenação por preço deve respeitar preço unitário válido, e ofertas expiradas nunca entram.

A API de busca textual usa os termos normalizados do título, atributos e descrição, com maior peso no título. Também aceita correspondências completas no nome da categoria ou do fornecedor. O documento textual é mantido pelo PostgreSQL e indexado em GIN. Preços desconhecidos ficam no fim das duas ordenações por preço. A ordenação por relevância usa a atualização e o ID como desempate. As fotos retornadas são servidas por uma rota que reavalia a autorização e a elegibilidade a cada requisição.

Exemplo de fórmula **apenas como hipótese**: score = 0,75 × similaridade normalizada + 0,15 × aderência textual/categoria + 0,10 × atualização. Se texto/contexto não existir, redistribuir pesos ou usar score visual; não misturar escalas sem normalização. Ajustar por conjunto rotulado; não exibir o score bruto como porcentagem.

### 9.4 Avaliação da qualidade

| Métrica | Meta piloto proposta |
|---|---|
| Conjunto de benchmark | 50–100 fotos reais autorizadas, com relevância anotada; separar avaliação de ajustes |
| Hit@5 (quando há candidato útil) | >= 70% |
| Cobertura (todas as consultas reais) | >= 60% com pelo menos uma alternativa útil |
| Latência P95 da busca visual | <= 5 s como alvo inicial; medir e comunicar processamento quando ultrapassar |
| Atualização de ofertas ativas | >= 80% confirmadas nos últimos 7 dias |

Não confundir cobertura do catálogo com qualidade do modelo. Guardar negativos e motivos de falha (produto ausente, resultado irrelevante, condição comercial inadequada, atraso). Não utilizar fotos privadas de visitantes em benchmarks sem autorização específica.

## 10. Aquisição e manutenção de catálogo

Acesso a catálogo é o maior risco comercial, não a programação.

- Obter acordo com fornecedores: autorização de uso de fotos/descrições, origem, contato, frequência de atualização, retirada e responsabilidade pelas condições informadas.
- Começar por um segmento (moda feminina casual), 5–10 fornecedores, 500–1.000 ofertas como hipótese.
- Importação manual e CSV antes de integrações. APIs/feeds oficiais e autorizados posteriormente. Não implementar captura indiscriminada de Instagram, WhatsApp ou sites.
- Template CSV UTF-8: `external_sku,title,category_slug,description,color,material,size_info,unit_price_cents,min_order_qty,availability,observed_at,image_reference,source_url`. O fornecedor é definido pelo contexto de importação.
- Referência da imagem deve associar upload ou objeto previamente autorizado; se houver download externo autorizado, restringir origem/host e impedir SSRF, limites e redirecionamentos indevidos.
- Validar colunas, encoding, tamanho do lote, datas, categoria, números, duplicidades e autorização. Relatório por linha e erro; importador não deve publicar silenciosamente dados inválidos.
- Upsert por fornecedor + SKU externo; transação por lote controlado; só indexar imagem nova/alterada. Usar idempotency key; repetir job com segurança.
- A importação administrativa inicial processa até 200 linhas por lote de forma síncrona, com até 2 MB por arquivo. A chave de idempotência considera fornecedor, conteúdo e confirmação de criação de ofertas sem SKU. Os códigos internos `~BM-` identificam essas ofertas em lotes posteriores. A [política de recebimento](./validation/catalog-intake.md#importação-no-buscamoda) descreve o reprocessamento e as referências de fotos.
- Moderar novos fornecedores e ofertas. Agendar revisão de validade, ocultação de dados expirados, reconfirmação e retirada.
- Gerar relatório de saúde: ofertas ativas, vencidas, sem foto, sem preço, com embedding pendente/falho, últimas atualizações.

## 11. Segurança, privacidade e governança

Metas de implementação; validar exigências jurídicas específicas (incluindo LGPD, direitos de uso, termos e publicidade) com profissional antes de publicar.

- HTTPS em produção; configuração por ambiente; segredos em secret store/env seguro; nenhuma credencial no repositório.
- Auth administrativa com senha hash forte e MFA quando viável; policies por recurso e papel; negado por padrão. Fornecedor P1 acessa somente suas ofertas.
- Validação backend de todos inputs; prevenir SQL injection via parametrização, XSS via escape, CSRF em ações de sessão, SSRF em mídia externa, upload malicioso, abuso de API e enumeração.
- Upload de consulta: JPEG, PNG e WebP como proposta; máximo 8 MB e 20 MP inicialmente; validar tipo real, decodificar/regravar, remover EXIF, impedir SVG e executáveis. Ajustar limites por benchmark.
- Object key aleatória, storage privado para consultas, sem nome original sensível; URL assinada apenas quando necessária e breve. Imagens de catálogo têm origem autorizada e derivados públicos.
- Consultas privadas: retenção proposta de até 24 h, remoção automática de foto e cache associado; sem treinamento ou publicação. Logs não incluem conteúdo de imagem, tokens, dados sensíveis ou URLs privadas.
- Rate limits iniciais configuráveis: busca textual 60/min por sessão/IP; imagem 5/min por sessão/IP, com limite diário e concorrência; adaptar para evitar abuso e prejudicar lojistas legítimas. 429 com mensagem.
- Logs de auditoria de ações administrativas, com dados sensíveis redigidos.
- Política de privacidade e termos reais, canal para solicitação/retirada, coleta mínima, revisão de consentimento/cookies quando publicidade e analytics entrarem.
- Dependências auditadas, imagens Docker mínimas, execução não root quando possível, privilégios mínimos no DB/storage, DB/Redis/vision fora da rede pública.
- Backups criptografados conforme ambiente, teste de restauração, procedimento de rollback e plano de incidentes.
- Contato externo: gerar link de canal reconhecido a partir de dados validados, usar `rel="noopener noreferrer"` quando abrir nova aba. Não encaminhar foto privada automaticamente.

## 12. SEO, aquisição e monetização

A busca por imagem é a principal funcionalidade; SEO deve trazer visitantes a páginas públicas úteis, não a páginas privadas ou infinitas de filtros.

- URLs estáveis, slug, title/description próprios, canonical e sitemap de categorias/fornecedores/ofertas publicados quando úteis e autorizados.
- SSR/pré-renderização ou HTML server-side para páginas públicas; testar HTML inicial e indexabilidade. Open Graph, imagens otimizadas, alt descritivo e redirects controlados.
- Consultas privadas, resultados individuais por foto, admin, páginas vazias e combinações infinitas de filtros não devem ser indexadas. Canonical/noindex conforme estratégia real; impedir sitemap de URLs expiradas/privadas.
- Não gerar milhares de páginas superficiais com IA apenas para anúncios. Conteúdo de descoberta deve atender a demanda real.
- Aquisição piloto: contato direto com lojistas (Store Vanilla como referência), fornecedores participantes, grupos comerciais com autorização, marketing de conteúdo útil e canais orgânicos.

Monetização P2, condicionada à utilidade:
- AdSense em páginas públicas úteis, sujeito à aprovação/políticas. Não interferir em resultado ou contato; identificar publicidade.
- Premium lojista: favoritos avançados e alertas de reposição; preço hipotético R$ 19,90/mês.
- Destaque fornecedor sinalizado e métricas agregadas; preço hipotético R$ 79,90/mês.
- Simulação, não previsão: 50 mil pageviews com RPM de R$ 10 = R$ 500; 50 lojistas premium = R$ 995; 10 fornecedores = R$ 799; total R$ 2.294 brutos antes de custos, taxas e tributos.
- Hipótese de custo operacional inicial: R$ 15–320/mês (infra incremental, domínio rateado, armazenamento, processamento), sem remunerar desenvolvimento. Cotar e medir antes de decidir.

## 13. Requisitos não funcionais

| Categoria | Requisito inicial proposto |
|---|---|
| Desempenho | Busca textual alvo P95 <= 700 ms backend em dataset piloto; visual P95 <= 5 s ponta a ponta; medir com carga realista |
| UX | Skeleton, feedback de processamento, lazy loading da grade fora da primeira dobra, paginação, prevenção de saltos de layout |
| Acessibilidade | Navegação por teclado, foco, labels, contraste, alt de produto, status anunciáveis, drawer acessível |
| Compatibilidade | Últimas versões suportadas de browsers principais; design mobile-first |
| Disponibilidade | Degradação graciosa da IA; busca textual e catálogo permanecem utilizáveis |
| Manutenibilidade | Tipagem, code style, testes, contratos de API, ADRs e migrations reversíveis quando viável |
| Observabilidade | Requisição correlacionada, métricas de latência/falha/fila, alertas de indexação/expiração |
| Privacidade | Retenção limitada, coleta mínima, exclusão de mídia temporária, proteção de endpoints |
| Escala | Monólito com jobs horizontais quando medição justificar; sem overengineering |

## 14. Analytics e indicadores

Eventos mínimos: `search_submitted` (tipo), `search_completed` (duração, quantidade), `search_failed` (código), `offer_viewed`, `supplier_contact_clicked`, `search_feedback_submitted`, `offer_reported`. Não guardar imagens, dados pessoais ou termos sensíveis sem necessidade. Evitar dupla contagem e não tratar clique como venda.

Indicadores: buscas úteis, Hit@5, cobertura, cliques/consultas, retorno em 30 dias, lojistas ativos semanalmente, fornecedores ativos, ofertas atualizadas, custo por consulta, intenção de pagar, P95, falhas de fila e tamanho do catálogo.

Meta de piloto proposta: 20 lojistas, 5 ativos semanalmente, pelo menos 5 dispostos a pagar; validar qualitativamente o benefício. A equipe deve decidir escalar, iterar ou interromper após medir os resultados.

## 15. Testes e critérios de aceite

### 15.1 Testes automatizados

- Unitários: regras de publicação, expiração, preço, filtros, transições, ranking e política de erros.
- Feature/API: auth admin, autorização, endpoints públicos, filtros combinados, paginação, validação, busca de outro visitante bloqueada, indisponibilidade, oferta expirada e rate limit.
- Integração banco: pgvector real no CI de integração; dimensão, distância, deduplicação por oferta, versão do modelo e filtros.
- Importação: CSV válido/inválido, linha parcial, duplicata, upsert, retry, despublicação, ausência de autorização.
- Worker: fake de EmbeddingProvider em testes rotineiros; integração com modelo fixado separadamente; timeout, resposta inválida, retry, idempotência e fila de falha.
- Frontend/Vitest: formulários, preview, filtros, formatação BRL/data, estados e componentes.
- E2E/Playwright: desktop e mobile, busca textual, imagem com fake determinístico, drawer, detalhes, contato e admin/importação.
- Segurança: upload adulterado/grande, XSS, acesso horizontal, SSRF em fontes externas, URL de consulta expirada e ausência de segredo em logs.
- Visual: comparar captura com mockup aprovado, validar hierarquia, 4 colunas, filtros e responsividade; ausência de clipping/scroll horizontal.

### 15.2 Cenários de aceite P0 (Given/When/Then)

| ID | Dado que | Quando | Então |
|---|---|---|---|
| AC01 | visitante sem conta | abre a home | pesquisa por texto e foto sem login |
| AC02 | ofertas válidas e expiradas | pesquisa “regata linho” | recebe apenas ofertas publicáveis, com preço/unidade e atualização |
| AC03 | vários fornecedores com mínimos distintos | aplica “Até 6 peças” | só recebe ofertas com mínimo conhecido <= 6 |
| AC04 | foto válida | envia pesquisa | vê preview/status e resultados sem expor imagem privada |
| AC05 | foto inválida/excede limite | envia | recebe mensagem específica; nenhum job perigoso é criado |
| AC06 | modelo fora do ar | busca por imagem | recebe erro tratável/fallback textual; catálogo continua funcionando |
| AC07 | catálogo sem correspondência | busca | não recebe falsos matches; pode ampliar filtros e tentar texto |
| AC08 | oferta de outro fornecedor | abre detalhe | vê condições, aviso, imagem e canal oficial |
| AC09 | usuário não-admin | chama API administrativa | recebe 401/403; nenhuma alteração ocorre |
| AC10 | importação repetida | reenvia mesmos dados | não duplica ofertas nem embeddings válidos |
| AC11 | autorização revogada/expirada | atualiza estado | oferta deixa de aparecer na busca e perfil |
| AC12 | visitante A inicia busca | visitante B tenta acessar ID | recebe resposta sem acesso aos dados de A |
| AC13 | tela mobile 390 px | abre resultados e filtros | encontra CTA, grid responsivo e drawer sem clipping |
| AC14 | resultado útil ou incorreto | envia feedback/denúncia | registro aceito, sem inventar venda ou retirar oferta automaticamente |
| AC15 | consulta ultrapassa retenção | job de limpeza roda | foto e resultados privados são removidos conforme política |

## 16. Infraestrutura e fluxo de desenvolvimento

Compose local proposto: `nginx`, `app` (PHP-FPM), `queue` (worker Laravel), `scheduler`, `postgres` com extensão pgvector disponível, `redis`, `vision`, storage S3 compatível opcional; frontend Vite dev server em desenvolvimento e build de produção otimizado. SSR exige processo/runtime configurado quando adotado. Fixar versões/digests quando adequado.

- Migrations, seeds com fornecedores fictícios e imagens autorizadas; scripts documentados de inicialização, testes e limpeza.
- Variáveis exemplificadas: APP_URL, DB_*, REDIS_*, FILESYSTEM_DISK, AWS_*, VISION_INTERNAL_URL, VISION_INTERNAL_TOKEN, VISION_MODEL_KEY, VISION_MODEL_VERSION, SEARCH_IMAGE_MAX_BYTES, SEARCH_TTL_HOURS. Nenhum valor secreto em `.env.example`.
- Pipeline: instalar deps conforme lock → lint PHP/JS → static analysis/typecheck → testes → build frontend → build imagens → scan → testes e2e conforme capacidade.
- Deploy: homologação separada, variáveis próprias, migration planejada, backup, restart coordenado de workers, health/readiness e rollback. Produção só após aprovação.
- Health checks: Laravel, visão pronta com modelo carregado, fila processando, storage, banco. Métricas agregadas e alertas de falhas.
- Escala: medir ocupação de CPU/memória/disco e custo por busca; não comprometer VPS de outros projetos. Cache de consultas por sessão e dados públicos com invalidação correta. Não cachear resultado privado publicamente.
- Logs: estruturados, correlação por request/job, sem segredos e sem conteúdo privado.

## 17. Roadmap e backlog ordenado

Planejamento inicial para 1 desenvolvedor, 8–10 h/semana. 12 semanas (96–120 h) é uma hipótese enxuta, não compromisso; prever folga adicional 25–40% e renegociar após benchmark, aquisição de catálogo e testes.

| Épico | Período indicativo | Entrega e gate |
|---|---|---|
| EP01 Validação | Semanas 1–2 | Entrevistas, piloto manual, fornecedores autorizados, benchmarks de concorrência. Sem dados/demanda, pausar. |
| EP02 Fundação | Semanas 3–4 | Docker, Laravel/Vue, DB, CI, estrutura, design tokens e shell público; projeto inicial executável. |
| EP03 Catálogo | Semanas 3–4 | Migrations, factories, categorias, admin/roles, fornecedores, ofertas, fotos e CSV; importação idempotente. |
| EP04 Busca | Semanas 5–6 | Texto, filtros, embeddings, fila, avaliação visual, fallback e expiração. |
| EP05 UI pública | Semanas 7–8 | Home, layout de resultados aprovado, mobile, detalhes, perfil, contato e categorias. |
| EP06 Feedback e métricas | Semanas 7–8 | Eventos, utilidade, denúncias, moderação, métricas de catálogo. |
| EP07 Hardening | Semanas 9–10 | Segurança, privacidade, SEO, testes, observabilidade, backups e revisão visual. |
| EP08 Piloto | Semanas 11–12 | Homologação, uso real restrito, relatório, decisão de continuidade. |
| EP09 Retenção (P1) | Após piloto | Conta opcional, favoritos e alertas. |
| EP10 Monetização (P2) | Após valor comprovado | Experimentos AdSense/premium e patrocínio transparente. |

### Backlog de tickets iniciais

- [x] EP01-01 — [Roteiro de entrevistas com lojistas](./validation/interviews.md).
- [ ] EP01-02 — Testar manualmente 30 fotos e registrar qualidade/tempo. [Protocolo](./validation/manual-search.md) e [planilha](./validation/manual-search.csv) preparados. Execução pendente.
- [ ] EP01-03 — Conseguir autorização e formato de catálogo dos fornecedores. [Abordagem](./validation/suppliers.md), [minuta](./validation/supplier-authorization.md) e [formato proposto](./validation/catalog-intake.md) preparados. Confirmações pendentes.
- [x] EP02-01 — Inicializar repositório, criar [README](../README.md) e registrar [ADR da stack](./adr/0001-arquitetura.md).
- [x] EP02-02 — Docker Compose, DB pgvector, Redis, storage e .env.example. [Inicialização e testes locais](../README.md#desenvolvimento-local).
- [x] EP02-03 — Configurar Laravel/Vue/TypeScript/Tailwind, lint, testes, CI. [Verificações locais](../README.md#verificações) e [CI no GitHub](https://github.com/vitor-mpereira/buscamoda/actions/runs/49836381894) aprovadas.
- [x] EP02-04 — Design tokens, AppHeader, CategoryNav e layout base responsivo. Prévia do frontend verificada no Chrome em 360, 390, 768, 1024, 1440 e 1536 px, com teste de navegação por teclado.
- [x] EP03-01 — Migrations, models, factories, categorias e seeds fictícios. [Suíte do catálogo](../phpunit.catalog.xml) validada no PostgreSQL de teste.
- [x] EP03-02 — Login administrativo, permissões, cadastro e arquivamento de fornecedores, registro e revogação de autorizações com auditoria. [Contrato administrativo](./openapi.yaml).
- [x] EP03-03 — Gestão administrativa de ofertas e fotos, elegibilidade de publicação, expiração, revogação e auditoria. [Contrato administrativo](./openapi.yaml).
- [x] EP03-04 — Importador CSV, relatório de inconsistências e reprocessamento seletivo. [Modelo e política de importação](./validation/catalog-intake.md).
- [x] EP04-01 — Busca textual, filtros e paginação. [Contrato da API](./openapi.yaml).
- [x] EP04-02 — Experimento local de busca visual com CLIP e SigLIP 2. [Resultados, licenças e recomendação](./benchmarks/ep04-02-busca-visual.md).
- [x] EP04-03 — Serviço privado SigLIP 2 INT8 em CPU e `EmbeddingProvider` com fake/testes. [Configuração e contrato interno](../services/vision/README.md).
- [x] EP04-04 — Indexação de fotos elegíveis no pgvector, reindexação por versão e novas tentativas no Redis. [Operação do worker](../services/vision/README.md#indexação-do-catálogo).
- [x] EP04-05 — Consulta visual privada por sessão, ranking paginado e limpeza automática da foto e do vetor. [Contrato da API](./openapi.yaml).
- [ ] EP04-06 — Benchmark rotulado, avaliação e fallback. Protocolo, avaliador offline e contrato de fallback implementados; execução com 50–100 fotos reais autorizadas continua pendente.
- [x] EP05-01 — Home pública, busca textual e modal acessível com validação, preview, envio e acompanhamento da busca visual.
- [x] EP05-02 — Página de resultados desktop conforme mockup, com filtros, ordenação, cards, paginação e estados de carregamento, vazio, processamento, expiração e erro.
- [x] EP05-03 — Grid responsivo, drawer acessível de filtros, tratamento de imagem quebrada e revisão visual em 360, 390, 768, 1024 e 1440 px.
- [x] EP05-04 — Oferta, fornecedor, diretório e contato.
- [x] EP06-01 — Feedback e denúncias, moderação.
- [x] EP06-02 — Eventos e métricas agregadas.
- [ ] EP07-01 — SEO, performance, segurança, privacidade e termos.
- [ ] EP07-02 — Testes integrados/e2e, revisão de deploy, backups.
- [ ] EP08-01 — Executar piloto e registrar indicadores/decisão. [Roteiro do piloto](piloto-ep08-01.md).

### Definition of Done

- Critérios de aceite demonstrados; nenhuma ação visual sem funcionalidade real ou estado claramente indisponível.
- Testes relevantes, lint e build passando; problemas externos explicitados.
- Validação e autorização revisadas; logs sem segredos/dados privados.
- Contrato de API, migration, README, ADR ou documentação atualizados.
- Interface responsiva, acessível e revisada com a referência aprovada.
- Sem regressão conhecida crítica; funções futuras fora do escopo protegidas/ocultas.
- Revisão manual do fluxo principal em ambiente de teste; mudanças de produção aprovadas.

## 18. Riscos e decisões em aberto

| Risco | Mitigação / decisão |
|---|---|
| Catálogo insuficiente/desatualizado | Piloto manual, autorização, atualização e expiração antes de automatizar |
| Similaridade confunde peça idêntica | Rótulo qualitativo, benchmark, confirmar tecido/medidas e preço |
| Custo/latência da IA | Spike com CPU/GPU/API; limites, fila, modelo fixado e fallback |
| Poucos lojistas retornam | Medir benefício real, foco no problema de reposição, não inflar escopo |
| Uso indevido de mídia | Autorização, origem, retirada, privacidade e retenção |
| Dependência do Google/AdSense | Canais diretos e validação; ads como complemento |
| Escopo excessivo | P0 enxuto, gates de fase, P1/P2 somente após piloto |

Ainda a decidir com o responsável:
- marca/domínio final (verificar disponibilidade; nome provisório);
- confirmação da stack e versões após inspeção de ambiente;
- modelo/checkpoint de embedding e custo/hardware;
- fornecedores reais, licença e política contratual;
- critérios definitivos de atualização e SLA;
- termos, privacidade, obrigações legais e publicidade;
- identidade final de home, detalhes, admin e perfil (derivadas do mockup, ainda não aprovadas individualmente);
- prazos e orçamento reais.

## 19. Prompt inicial sugerido para o agente

> Você é meu parceiro de desenvolvimento do BuscaModa Atacado. Leia integralmente `docs/PROJECT_SPEC.md` e examine `docs/layout-buscamoda.png`. Antes de codificar, analise o repositório e me apresente o plano do próximo épico, com as decisões de arquitetura, dependências, arquivos, testes e critérios de aceite. Priorize P0, preserve o layout aprovado e não implemente funcionalidades futuras sem aprovação. Comece pela fundação (EP02), caso EP01 esteja validado, ou proponha um spike técnico local com dados fictícios sem assumir que a validação comercial aconteceu. Trabalhe por um ticket de cada vez, execute e relate verificações reais, mantenha a documentação atualizada e não exponha dados privados ou segredos.
