# Catálogo de fornecedores por assinatura

## Direção do produto

A administradora mantém as peças, fotos próprias, fornecedores, contatos e atualizações. O lojista paga pelo acesso ao catálogo para descobrir o fornecedor de uma peça e negociar diretamente com ele. A assinatura remunera o acesso à curadoria. A compra das peças ocorre diretamente com o fornecedor.

O sistema atual será adaptado. Cadastro administrativo, importação, busca textual e visual, auditoria e processamento de imagens continuam como base. Fornecedores não terão área de cadastro ou manutenção própria nesta versão.

## Decisões propostas para a primeira versão

- Home pública com apresentação do serviço e explicação do acesso. Catálogo, fotos, resultados e contatos disponíveis apenas a administradores e lojistas com acesso vigente. Uma amostra pública poderá ser aprovada posteriormente.
- Conta única por pessoa, com papéis admin e member existentes. A assinatura e o direito de acesso serão independentes do papel do usuário.
- Um plano inicial com prazo de acesso. Preço, duração, teste gratuito e regras comerciais precisam ser definidos antes de ativar cobrança.
- Primeira liberação manual pelo admin após confirmação do pagamento. Registrar responsável, início, término e motivo. Automatizar cobrança em entrega posterior, quando o provedor e as regras comerciais estiverem escolhidos.
- Acesso vencido permite login e consulta à situação da conta. Consulta ao catálogo exige acesso vigente. O admin recebe acesso pelo seu papel.

Essas decisões definem uma proposta técnica inicial. A visibilidade da vitrine e o modelo comercial devem ser confirmados antes da implementação das respectivas telas.

## EP10 — Regras de acesso e adequação do catálogo

Matriz inicial para implementar na EP12:

| Perfil | Apresentação e login | Conta e situação do acesso | Catálogo e busca | Administração |
|---|---|---|---|---|
| Visitante | Sim | Solicitar login | Solicitar login | Solicitar login |
| Lojista sem concessão ou com acesso vencido/revogado | Sim | Sim | Mostrar instruções para contratar/renovar | Negar |
| Lojista com acesso vigente | Sim | Sim | Sim | Negar |
| Administradora | Sim | Sim | Sim | Sim |

O início é inclusivo e o vencimento é exclusivo. Qualquer concessão vigente e não revogada permite acesso. Revogar uma concessão não cancela outras concessões do mesmo usuário. Consultas usam o horário atual a cada autorização. O papel member é preservado para assinantes. A Gate `access-catalog` centraliza a decisão e será aplicada às rotas na EP12.

- [ ] EP10-01 — Registrar a matriz de acesso para visitante, lojista sem acesso, assinante vigente, vencido e administrador. Definir mensagens e jornada de contratação.
- [ ] EP10-02 — Revisar os dados de peças e fornecedores para curadoria administrativa com fotos próprias. Preservar origem e evidência de direitos sobre as imagens e informações. Identificar demonstrações claramente.
- [ ] EP10-03 — Modelar concessões de acesso com início, término, revogação, origem e administrador responsável. Definir um único serviço de autorização usado por todas as rotas.

Aceite: regras explícitas para datas de início/fim, revogação, acesso administrativo e alterações concorrentes. Uma concessão manual não pode ser criada pelo próprio lojista.

## EP11 — Conta e área do lojista

- [ ] EP11-01 — Cadastro, login, logout, verificação de e-mail e recuperação de senha com mensagens em português e limites de tentativas.
- [ ] EP11-02 — Área da conta mostrando situação do acesso, vencimento e instruções de contratação ou renovação.
- [ ] EP11-03 — Administração de lojistas e concessões manuais com auditoria de liberação, extensão e revogação.

Aceite: usuário comum não altera papel, período ou situação de acesso. Recuperação de senha e verificação de e-mail funcionam com transporte de e-mail de teste no desenvolvimento.

## EP12 — Proteção do catálogo e experiência exclusiva

- [ ] EP12-01 — Proteger páginas, APIs, busca textual, upload e consulta visual, detalhes, diretório, contatos e todas as mídias do catálogo no backend. Revisar cache, respostas Inertia e acesso por URLs já conhecidas.
- [ ] EP12-02 — Adaptar home, navegação e estados de acesso. Manter busca e comparação para assinantes.
- [ ] EP12-03 — Retirar catálogo exclusivo do sitemap e da indexação. Revisar HTML inicial, metadados e previews sociais para evitar exposição de dados exclusivos.
- [ ] EP12-04 — Verificar titularidade da consulta visual e acesso vigente também no polling. Definir encerramento de consultas pendentes após revogação e validar expiração de sessão.

Aceite: visitante e lojista vencido não obtêm fotos, contatos ou resultados por rotas diretas, APIs, cache ou IDs conhecidos. Administradora e assinante vigente conseguem completar a jornada.

## EP13 — Cobrança e operação da assinatura

- [ ] EP13-01 — Definir preço, período, renovação, cancelamento, canal de suporte e regras de reembolso. Documentar a confirmação de pagamento manual para a primeira rodada.
- [ ] EP13-02 — Quando escolhido o provedor, integrar checkout da assinatura e webhooks autenticados, idempotentes e tolerantes à entrega fora de ordem. Registrar apenas referências necessárias do pagamento.
- [ ] EP13-03 — Testar aprovação, pagamento pendente, falha, renovação, cancelamento e reembolso no sandbox antes de ativar cobrança real.

Aceite: retorno do navegador não libera acesso sozinho. Liberação depende da confirmação confiável do pagamento ou ação administrativa auditada. Cancelamento e término do período têm regras comerciais explícitas.

## EP14 — Validação e piloto pago

- [ ] EP14-01 — Testes de autorização cobrindo todos os tipos de usuário, fronteiras de datas, mídia, busca e concessões. Jornada em navegador de cadastro até consulta de fornecedor.
- [ ] EP14-02 — Revisar termos, privacidade, suporte, deploy, backups e configuração de e-mail para o novo modelo.
- [ ] EP14-03 — Ensaio local com dez peças simuladas e contas fictícias. Depois, piloto com lojistas, fotos e catálogo autorizados. Medir adesão, uso, renovação, utilidade e esforço da administradora.

Aceite: registrar evidências e pendências do piloto. Separar métricas de simulação das métricas comerciais.

## Banco de dados e transição local

Os papéis admin/member existentes atendem aos dois perfis. Preservar as migrations de catálogo, usuários, auditoria, busca e métricas. Criar migrations incrementais para acesso e cobrança quando os modelos forem implementados.

A revisão atual não identificou necessidade de apagar migrations. Recriar o banco agora apagaria a conta administrativa e o catálogo de demonstração sem resolver a mudança de produto. Se uma mudança estrutural exigir reconstrução local, preparar backup e seed reproduzível, identificar o banco exato e testar em banco separado antes da execução.

## Sequência

## Andamento da primeira implementação

Implementados e cobertos pelos testes locais: decisão central de acesso com e-mail confirmado, concessões manuais auditadas, cadastro/login/logout, recuperação de senha, confirmação de e-mail, tela administrativa de lojistas e proteção das páginas, APIs e mídias. As migrations são incrementais. A cobrança continua manual.

Pendências antes do piloto pago: definir as condições comerciais da EP13-01, revisar a apresentação pública e os textos comerciais, traduzir o conteúdo padrão das notificações por e-mail, configurar entrega real de e-mail e revisar termos e privacidade. Extensão de prazo usa uma nova concessão. A página da conta mostra a situação de acesso, e a exibição detalhada de vencimento ainda precisa ser concluída. A avaliação com fotos reais autorizadas e os ensaios de homologação seguem pendentes.

Começar por EP10-01 e EP10-03, depois EP11 e EP12. Com a liberação manual, executar o ensaio local de EP14-03. EP13-01 precisa estar resolvida antes de receber pagamentos. A automação de EP13-02/03 pode ser realizada após validar a operação manual.

O backlog EP01–EP08 permanece como histórico técnico. O piloto comercial antigo será replanejado conforme esta direção. EP09 de retenção deixa de ser a próxima prioridade. A nova sequência começa no EP10 para preservar as referências anteriores.
