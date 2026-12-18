# Vanilla Fornecedores

Buscador de moda feminina no atacado para lojistas que precisam repor peças. A proposta é pesquisar por descrição ou foto, comparar condições e entrar em contato direto com o fornecedor. O MVP não inclui carrinho, checkout ou pagamentos.

## Estado do projeto

A direção atual é um catálogo de fornecedores por assinatura para lojistas, mantido pela administradora com fotos próprias. O planejamento da adaptação está nos [EP10–EP14](docs/plano-catalogo-assinantes.md). O acesso é concedido manualmente pela administração. A cobrança automatizada está planejada.

Para testar localmente, aplique as migrations e crie uma conta em `/cadastro`. Confirme o e-mail pelo link enviado pelo transporte configurado (o padrão `MAIL_MAILER=log` grava no log local). No painel administrativo, abra **Acesso dos lojistas**, localize o e-mail e conceda um período. O lojista pode acompanhar a situação em `/conta`. A consulta do catálogo exige e-mail confirmado e concessão vigente. A administradora acessa pelo papel admin.

O ambiente local reúne Nginx, PHP 8.4 FPM, Laravel 13, PostgreSQL 17 com pgvector e Redis. A interface pública usa Inertia 3, Vue 3, TypeScript, Vite e Tailwind CSS. A validação comercial está pendente.

## Documentação

- [Identidade Vanilla Fornecedores](docs/identidade-vanilla.md)

- [Especificação e backlog](docs/PROJECT_SPEC.md)
- [Fluxo de contribuição](CONTRIBUTING.md)
- [Referência visual aprovada para resultados](docs/layout-buscamoda.png)
- [ADR 0001 — Arquitetura e ambiente](docs/adr/0001-arquitetura.md)
- [Entrevistas com lojistas](docs/validation/interviews.md)
- [Teste manual de busca por foto](docs/validation/manual-search.md)
- [Experimento de modelos para busca por foto](docs/benchmarks/ep04-02-busca-visual.md)
- [Protocolo de avaliação da busca visual](docs/benchmarks/ep04-06-protocolo.md)
- [Roteiro de deploy e ensaio de restauração](docs/operacao-deploy.md)
- [Participação dos fornecedores](docs/validation/suppliers.md)

## Desenvolvimento local

Use PowerShell na raiz do projeto com Docker Desktop em modo Linux e Docker Compose. Na primeira execução, gere duas senhas independentes. O script se recusa a substituir um arquivo existente.

```powershell
if (!(Test-Path .env)) { .\infra\setup-env.ps1 }
docker compose config --quiet
docker compose up -d --build --wait --wait-timeout 120
docker compose ps
docker compose exec -T app php infra/check.php
curl.exe -fsS http://127.0.0.1:8080/healthz
```

Espere quatro serviços saudáveis. O teste PHP verifica a distância entre vetores, grava e lê uma chave temporária no Redis e testa arquivos nos diretórios público e privado. A resposta `ok` em `/healthz` verifica o Nginx. Se a porta estiver ocupada, ajuste `APP_PORT` e `APP_URL` no arquivo local e use a nova porta no teste.

### Aplicação

Use Node 24 e npm 11 no host. O PHP e o Composer rodam no contêiner. Depois de iniciar os serviços, instale as versões dos arquivos de lock. Gere a chave apenas na primeira instalação, se estiver vazia.

```powershell
docker compose exec -T -e COMPOSER_HOME=/tmp/composer app composer install --no-interaction
if (Select-String -Quiet -Path .env -Pattern '^APP_KEY=$') { docker compose exec -T app php artisan key:generate }
npm.cmd ci
npm.cmd run build
```

Abra [a Home pública](http://127.0.0.1:8080/) e confira a busca por texto e o modal de busca por foto. A rota [de saúde do Laravel](http://127.0.0.1:8080/up) verifica a inicialização da aplicação. Use `npm.cmd run dev` para trabalhar com atualização automática. Se o host usa Node 22, é possível executar cada comando npm com o prefixo `npx.cmd --yes --package=node@24 --package=npm@11 -- npm` no lugar de `npm.cmd`.

A busca da Home abre `/busca`, que consome a API pública e mantém termos, filtros, ordenação e paginação na URL. Resultados visuais usam o identificador privado da sessão em `visual` e nunca incluem a foto na URL.

Em telas de até 1023 px, os filtros aparecem em um drawer modal. Ele fecha por botão, Escape ou clique externo, bloqueia o scroll do fundo enquanto aberto e devolve o foco ao acionador.

Sessões, cache e fila usam Redis. A [indexação visual](services/vision/README.md#indexação-do-catálogo) usa um worker dedicado. A Home funciona sem consultar o catálogo; processar uma foto exige o serviço visual e o worker. Para instalações novas, mantenha as pastas de cache e logs graváveis pelo usuário www-data do contêiner.

### Catálogo local

Com a aplicação iniciada, aplique as migrations do catálogo e carregue a taxonomia inicial. Para incluir a oferta fictícia em rascunho, execute o terceiro comando. Ele grava uma imagem técnica de um pixel no armazenamento privado.

```powershell
docker compose exec -T app php artisan migrate
docker compose exec -T app php artisan db:seed
docker compose exec -T app php artisan db:seed --class=CatalogDemoSeeder
```

### Indexação pública

Em instalações públicas, configure `APP_URL` com a origem do site. Ative `PUBLIC_INDEXING=true` apenas quando estiver pronto para divulgar as páginas de ofertas e fornecedores elegíveis. Nesse modo, o sitemap fica em `/sitemap.xml`. Em desenvolvimento, mantenha o valor padrão `false`.

Após ativar a configuração, confira no domínio público se `/robots.txt` anuncia o sitemap com a origem HTTPS correta, se `/sitemap.xml` só lista páginas vigentes e se `/busca` responde com `X-Robots-Tag: noindex`. Confira também no HTML inicial de uma oferta se a URL canônica usa a mesma origem.

Para automatizar a checagem em homologação, use os slugs de uma oferta pública vigente e do seu fornecedor:

```bash
node experiments/check-indexing.mjs https://catalogo.example.test slug-da-oferta slug-do-fornecedor
```

### Administração

Aplique as migrations e crie uma conta administrativa pelo terminal interativo. A senha é digitada sem eco, deve ter pelo menos 16 caracteres e pode ter até 72 bytes. O comando recusa um e-mail já cadastrado e não há conta administrativa no seed.

```powershell
docker compose exec app php artisan admin:create
```

Entre em [Administração](http://127.0.0.1:8080/admin/login). A lista permite cadastrar, editar e arquivar fornecedores, além de registrar e revogar uma autorização. O arquivamento preserva as ofertas relacionadas. Para WhatsApp, informe o número no formato internacional com DDI.

A referência da autorização identifica um documento mantido em local privado. A trilha de auditoria registra o autor e a ação sem copiar a referência ou os contatos. Os [endpoints administrativos](docs/openapi.yaml) usam a mesma sessão e a proteção CSRF do site.

O menu **Ofertas** permite criar rascunhos, enviar ou substituir fotos, confirmar condições, publicar, pausar e arquivar. As fotos autorizadas são regravadas como WebP sem os metadados originais e ficam no armazenamento privado. Reconstrua o serviço PHP com `docker compose up -d --build --wait` ao atualizar o suporte a imagens.

A publicação exige fornecedor ativo com autorização vigente, categoria ativa e ao menos uma foto autorizada. Alterações nos dados de uma oferta publicada exigem nova confirmação. O prazo inicial é de 30 dias a partir da confirmação, ajustável em `CATALOG_OFFER_VALIDITY_DAYS`. A consulta de elegibilidade já exclui ofertas vencidas. A revogação pausa as ofertas do fornecedor, invalida suas fotos e inicia a remoção dos arquivos privados.

Com o agendador Laravel ativo, a formalização do vencimento e as novas tentativas de limpeza rodam a cada hora. O Compose local permite executá-las manualmente.

```powershell
docker compose exec -T app php artisan catalog:expire-offers
docker compose exec -T app php artisan catalog:purge-media
```

Em **Importações**, baixe o modelo, escolha um fornecedor ativo com autorização vigente e envie um CSV UTF-8 de até 2 MB e 200 ofertas. O relatório identifica as linhas rejeitadas e pode ser baixado em CSV. O processamento preserva os registros aceitos ao reprocessar pendências do mesmo lote. Novas ofertas entram como rascunhos. Uma alteração em oferta publicada a pausa até nova confirmação, como na edição manual.

Use o SKU do fornecedor para atualizar uma oferta. Para confirmar a criação de novas ofertas sem SKU, marque a opção no formulário e guarde os códigos `~BM-…` no relatório. Use esse código na coluna `external_sku` nas próximas planilhas. Um reenvio com os mesmos bytes, fornecedor e opção de criação retorna o mesmo lote.

Nas primeiras importações, deixe `image_reference` vazio e envie as fotos depois pela tela de oferta. Em atualizações, `foto:ID` pode indicar uma foto já autorizada e vinculada àquela oferta. O CSV original fica privado e serve ao reprocessamento. Consulte o [guia do catálogo](docs/validation/catalog-intake.md) para ver o formato.

### Busca textual

Após aplicar as migrations, consulte `GET /api/v1/search` sem login. Use, por exemplo, os filtros mostrados abaixo. O endpoint retorna apenas ofertas elegíveis para exibição, por isso os rascunhos criados pelo seed não aparecem.

```powershell
curl.exe --get http://127.0.0.1:8080/api/v1/search --data-urlencode "q=regata linho" --data-urlencode "state[]=SP" --data-urlencode "max_min_order_qty=6"
```

Sem `q`, o endpoint lista as ofertas elegíveis. O padrão são 24 ofertas por página, com máximo de 48. Consulte o [contrato da API](docs/openapi.yaml) para ver todos os parâmetros de busca.

### Serviço de inferência visual

O perfil `vision` ativa o encoder SigLIP 2 INT8 em CPU. A busca textual funciona com esse perfil desativado. O [guia do serviço](services/vision/README.md) descreve a configuração, o contrato interno e como testar o modelo.

A API de busca por imagem usa a sessão do navegador e a fila `vision-search`. Veja como [iniciar o worker e consultar o status](services/vision/README.md#busca-por-imagem).

### Verificações

```powershell
docker compose exec -T -e COMPOSER_HOME=/tmp/composer app composer check
npm.cmd run check
```

O primeiro comando executa Pint, Larastan e PHPUnit. O segundo executa ESLint, vue-tsc, Vitest e o build do Vite. O [fluxo de integração contínua](.github/workflows/ci.yml) usa os mesmos comandos, inicia a infraestrutura e verifica a resposta HTTP.

As verificações de integridade do catálogo usam PostgreSQL e recriam as tabelas no banco dedicado `buscamoda_test`. Reserve esse banco exclusivamente para testes. No PowerShell, prepare o banco e execute a suíte assim.

```powershell
Get-Content -Raw infra/postgres/test-database.sql | docker compose exec -T postgres psql -U postgres -d postgres
docker compose exec -T -e DB_DATABASE=buscamoda_test app php vendor/bin/phpunit -c phpunit.catalog.xml
```

Somente o Nginx publica porta no host, restrita a 127.0.0.1. Os serviços usam nomes internos fixos conforme o modelo de ambiente. O Redis é exclusivo da rede do Compose. O PHP usa o papel PostgreSQL `buscamoda`, sem privilégios administrativos. A inicialização SQL só roda em um volume vazio. Alterar senhas no arquivo depois disso exige atualizar também os papéis no banco. Evite exibir a configuração expandida, que contém segredos.

Use `docker compose stop` para parar e `docker compose up -d --wait` para retomar. Os volumes nomeados mantêm o banco, o Redis e `storage/app` entre recriações. Os arquivos desse diretório ficam no volume Docker. Não remova volumes se precisar dos dados. Para diagnosticar uma falha, consulte `docker compose ps -a` e `docker compose logs --tail 50 SERVIÇO`, substituindo SERVIÇO por nginx, app, postgres ou redis.

Trabalhe em um ticket aprovado por vez. Para desenvolvimento, use dados fictícios e imagens próprias ou licenciadas. Guarde entrevistas preenchidas, autorizações, catálogos reais, fotos de consulta e segredos fora do repositório. Os arquivos em `docs/validation/` são modelos em branco e exemplos fictícios.
