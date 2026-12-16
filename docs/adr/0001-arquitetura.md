# ADR 0001 — Monólito modular e ambiente de desenvolvimento

**Data** 16/12/2026 · **Ticket** EP02-01

**Estado** Laravel 13 e PHP 8.4 aprovados no EP02-02 e integrados no EP02-03. O ambiente local usa PostgreSQL 17 com pgvector, Redis 7.4 e volumes Docker.

## Contexto

O piloto precisa de catálogo moderado, busca pública por texto e imagem e contato direto. A disponibilidade de dados autorizados e a qualidade da inferência ainda precisam ser demonstradas. A fundação local pode avançar com dados fictícios.

## Decisão

- Laravel centraliza autorização, publicação, validade e regras comerciais. Catálogo, fornecedores, busca, ingestão, identidade e métricas entram como módulos à medida que os tickets exigirem. As rotas web e REST compartilham os mesmos casos de uso.
- Vue 3, TypeScript, Inertia, Vite e Tailwind compõem a interface. Preservar o layout aprovado. Validar HTML inicial das páginas indexáveis com SSR ou renderização híbrida antes da publicação. Não habilitar cadastro público de lojistas no P0.
- PostgreSQL atende à busca textual e, com pgvector, à busca vetorial exata inicial. Adiar índice aproximado e dimensão dos vetores até medir o catálogo e escolher o modelo.
- Redis e workers Laravel processam tarefas assíncronas. Um serviço Python privado fornecerá embeddings por contrato substituível em testes. Falhas de inferência não devem interromper a pesquisa textual.
- Separar mídia autorizada do catálogo e consultas temporárias privadas. O navegador não terá acesso direto à inferência ou ao armazenamento privado.

## Compatibilidade e próximos testes

| Componente | Evidência e encaminhamento |
|---|---|
| PHP e Laravel | O Windows tem PHP 8.2.29 e Composer 2.8.9, sem pdo_pgsql. O PHP local atende à faixa do Laravel 12, mas o suporte de segurança termina em 24/02/2027. Proposta para o projeto novo — Laravel 13 com PHP 8.4 e pdo_pgsql em contêiner. O Laravel 13 exige PHP 8.3 ou superior. [Política oficial](https://laravel.com/docs/13.x/releases) |
| Frontend | Node 22.17.0 e npm 10.9.2 disponíveis. O Node atende ao mínimo 22.12 da linha 22 indicado pelo [Vite](https://vite.dev/guide/). Conferir as dependências efetivas e o build no EP02-03. [Integração Laravel e Vue](https://laravel.com/docs/13.x/starter-kits#vue) |
| Infraestrutura | Docker CLI 29.6.2 e Compose 5.3.1 instalados. O mecanismo Linux não respondeu na inspeção. No EP02-02 validar o serviço, as imagens escolhidas, a conexão PDO, a extensão [pgvector](https://github.com/pgvector/pgvector) e o Redis. |

## Verificação do EP02-02

O Docker Engine 29.6.2 respondeu na conta do usuário. Os quatro serviços passaram nas verificações de saúde. O PHP 8.4.28 executou uma consulta de distância vetorial via PDO e verificou leitura e gravação no Redis e nos dois diretórios do volume local. O Nginx respondeu com sucesso em `/healthz` e negou `/.env` com 404. Os resultados da tabela anterior descrevem a inspeção inicial do EP02-01.

## Verificação do EP02-03

Laravel 13.47 e Inertia Laravel 3.8 foram instalados com Composer no PHP 8.4 do contêiner. A instalação no volume montado do Windows excedeu 300 segundos ao extrair o framework. O Composer agora permite até 1.800 segundos por processo. O frontend usa Node 24 e npm 11, combinação validada localmente após falha do npm 10. A resolução exata está registrada em `composer.lock` e `package-lock.json`.

O Vitest usa threads para evitar a falha de inicialização do processo separado observada no Windows. A coleta local do Inertia DevTools permanece desativada para evitar a persistência de dados das requisições. A página técnica usa renderização no cliente e noindex. A estratégia de indexação das páginas públicas continua pendente.

## Consequências

Um único backend reduz a duplicação das regras e simplifica o desenvolvimento. O isolamento da inferência exige monitorar fila, tempo limite e falhas. SSR pode exigir um processo Node adicional. O uso de contêineres evita trocar o PHP do Windows, mas exige Docker operacional. As tags das imagens locais podem receber atualizações. Registrar versões exatas nas imagens e arquivos de lock antes da homologação.
