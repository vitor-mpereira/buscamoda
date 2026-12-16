# EP01-02 — Teste manual de reposição por foto

**Pergunta da rodada** — Em quantas de 30 buscas reais a lojista encontra pelo menos uma oferta que consideraria para reposição?

Use a [planilha de registro](./manual-search.csv) como modelo. A meta proposta na especificação é **18 de 30 buscas úteis (60%)**. A rodada mede a experiência de busca manual no catálogo disponível. A avaliação do modelo de IA e o Hit@5 pertencem ao EP04.

## Antes da primeira busca

1. Reúna 30 necessidades reais de reposição, com uma foto autorizada por caso. Evite contar ângulos diferentes da mesma peça como buscas distintas. Inclua diferentes categorias e condições de fotografia conforme os casos recebidos. Não escolha as consultas com base no que existe no catálogo.
2. Confirme permissão para usar cada foto nesta pesquisa e para consultar cada catálogo. Registre escopo, prazo, retirada e referência da autorização em controle privado. Não envie imagens a buscadores externos ou fornecedores sem permissão específica. Não reutilize as fotos para treinamento, publicação ou avaliação futura.
3. Guarde fotos e evidências fora do repositório, em local privado com acesso restrito. Use os códigos F01 a F30 para associá-las à cópia privada da planilha. Não grave nomes, contatos, caminhos privados nem URLs assinadas no CSV. Remova as fotos ao fim da finalidade ou antes, caso a autorização seja retirada ou expire.
4. Registre em uma nota privada da rodada a data, os canais autorizados, a versão ou data de consulta dos catálogos e quem fará a busca. Mantenha as mesmas fontes e o mesmo limite de tempo para todas as buscas. Se faltarem autorizações, deixe os casos pendentes.
5. Antes de mostrar resultados, pergunte à lojista quais características precisam ser preservadas, quais diferenças aceita e quais condições inviabilizam a compra. Registre apenas os requisitos declarados, como tecido, modelagem, preço máximo por peça, quantidade mínima aceita ou região.

## Como executar cada busca

**Parâmetros propostos para esta rodada** — Até 10 minutos de procura ativa e até três ofertas distintas por foto. Confirme os parâmetros antes da primeira busca. O objetivo é comparar tentativas com o mesmo esforço.

1. Preencha categoria, características essenciais e limites comerciais. Inicie o cronômetro ao abrir a referência para procurar ofertas.
2. Procure manualmente nas fontes autorizadas. Pause o cronômetro durante interrupções e esperas por respostas. Registre o segundo em que encontrou a primeira candidata, mesmo que ela depois seja rejeitada.
3. Pare ao selecionar três candidatas, esgotar as fontes ou atingir o limite. Registre o tempo ativo total em segundos e o motivo da parada. Se não encontrar nada, mantenha o caso na amostra.
4. Mostre à lojista as candidatas com foto, preço unitário, pedido mínimo, região, disponibilidade informada e data de atualização, quando conhecidos. Não afirme que as peças são idênticas. Pergunte “Quais dessas opções, se alguma, você consideraria para repor a peça? Por quê?”.
5. Preencha uma ficha por candidata. Se faltar confirmação de uma condição essencial, marque a candidata como inconclusiva. Registre a espera separadamente. Proponho encerrar a avaliação após 48 horas da seleção, aplicando a mesma janela a todos os casos.
6. Consolide uma linha por foto no CSV. Uma busca com três candidatas úteis vale um único sucesso. Se o procedimento for interrompido por falha de acesso ou retirada de autorização, não registre uma falha de relevância. Documente a ocorrência sem dados pessoais e complete a amostra com um caso autorizado.

## Ficha por candidata

Copie a tabela para o registro privado da rodada. Use códigos locais para rastrear a origem. Não reproduza fotos na ficha.

| Campo | Preenchimento |
|---|---|
| Consulta e candidata | F01 a F30 e A, B ou C |
| Fonte e oferta | Códigos internos vinculados ao catálogo consultado |
| Semelhança visual | 0, 1 ou 2 conforme a escala abaixo |
| Evidência visual | Características em comum e diferenças relevantes |
| Condições observadas | Preço por peça, mínimo, região, disponibilidade e data da informação |
| Compatibilidade comercial | Atende, não atende ou falta informação essencial |
| Decisão da lojista | Consideraria, descartaria ou sem resposta |
| Resultado e justificativa | Útil, rejeitada ou inconclusiva, com motivo breve |

**Escala visual proposta**

- **0** — Outra categoria ou ausência de característica indispensável.
- **1** — Modelo próximo com diferenças que a lojista aceita.
- **2** — Todas as características visuais essenciais observáveis coincidem. Isso não comprova identidade de SKU, composição ou estoque.

Uma candidata é **útil** quando recebe 1 ou 2, atende às condições essenciais, não está vencida ou indisponível e a lojista confirma que a consideraria. Um preço desconhecido não equivale a zero. Se houver teto de preço, é preciso confirmar o preço unitário para avaliar esse requisito.

## Preenchimento do CSV

Abra o modelo em UTF-8 com separador ponto e vírgula. Use uma cópia privada. Célula vazia significa dado ainda não coletado. Use NA quando não se aplicar e ND para informação desconhecida.

| Campo | Regra |
|---|---|
| id, status | Preserve o ID. Use pendente, em_avaliacao ou concluida |
| categoria, essenciais, limites | Registre antes da busca. Escreva “sem restrições” apenas se confirmado |
| primeira_s, total_s | Segundos ativos até a primeira candidata e até a parada. Sem candidata, use NA em primeira_s |
| parada | tres_candidatas, fontes_esgotadas ou tempo_limite |
| candidatas, uteis | Inteiros de 0 a 3. Úteis nunca supera candidatas |
| melhor_visual | Maior nota visual entre todas as candidatas ou NA se nenhuma |
| espera_min | Minutos decorridos da seleção até a decisão final ou encerramento da janela. Zero para decisão imediata e NA sem candidatas |
| resultado | util se houver ao menos uma útil. Caso contrário, inconclusiva se restar avaliação incerta, ou sem_alternativa se nenhuma candidata atender |
| motivo | NA para sucesso. Nos demais casos use sem_candidata, diferenca_visual, condicao_comercial, indisponivel, dados_insuficientes ou sem_resposta |

## Fechamento da rodada

Confira os 30 IDs distintos, as autorizações e as fichas. O tempo até a primeira candidata não pode exceder o total. Uma consulta sem candidatas tem zero úteis. Não retire casos difíceis ou inconclusivos do denominador. Até completar a rodada, informe apenas o progresso e os números parciais.

| Indicador | Cálculo | Resultado |
|---|---|---|
| Progresso | Consultas concluídas de 30 | ___ / 30 |
| Cobertura útil | Consultas com resultado util ÷ 30 × 100 | ___% |
| Sem alternativa | Consultas com resultado sem_alternativa | ___ |
| Inconclusivas | Consultas com resultado inconclusiva | ___ |
| Tempo ativo típico | Mediana de total_s das 30 buscas, incluindo falhas | ___ s |
| Tempo até a primeira candidata | Mediana de primeira_s apenas quando houve candidata, indicando o tamanho da amostra | ___ s em ___ casos |
| Principais obstáculos | Quantidade por motivo, separando falta de informação de rejeição | ___ |

Os três resultados devem somar 30. Compare o número de buscas úteis com a meta de 18. Registre quais categorias ficaram sem cobertura e se o limite de tempo afetou a procura. Uma busca sem candidata não prova ausência no catálogo. Se a meta não for atingida, investigue os motivos antes de ampliar o investimento. Mesmo atingindo a meta, avalie as entrevistas e as autorizações dos fornecedores antes de avançar.
