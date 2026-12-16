# EP04-02 — Avaliação de modelos de busca visual

**Recomendação para o protótipo do EP04-03** — Usar SigLIP 2 ViT-B/16 INT8 em CPU como primeiro provedor experimental e manter CLIP ViT-B/32 INT8 como referência de comparação. O CLIP entregou melhor primeira posição e menor custo de processamento neste ensaio. A [ficha original do CLIP](https://github.com/openai/CLIP/blob/main/model-card.md#out-of-scope-use) descreve implantação como fora do uso pretendido e pede validação no domínio mesmo para busca em ambiente controlado. O SigLIP 2 permite seguir com a integração interna enquanto coletamos evidência no catálogo do BuscaModa.

## Pesos e licenças

| Encoder avaliado | Licença declarada | Vetor | Pesos INT8 |
|---|---|---:|---:|
| CLIP ViT-B/32 | MIT no [artefato ONNX do Xenova](https://huggingface.co/Xenova/clip-vit-base-patch32/tree/6b7c523703ae26e39be4b03774966f8571c7f523). Confira também o [repositório original](https://github.com/openai/CLIP) | 512 dimensões | 84,5 MiB |
| SigLIP 2 ViT-B/16, entrada de 224 px | Apache-2.0 nos [pesos originais do Google](https://huggingface.co/google/siglip2-base-patch16-224) e no [artefato ONNX Community](https://huggingface.co/onnx-community/siglip2-base-patch16-224-ONNX/tree/dedd1e35000301332db9d8d769b3c0f9d5af72ad) | 768 dimensões | 90,2 MiB |

O [manifesto](../../experiments/visual-search/artifacts.json) registra as revisões completas do conjunto de dados e dos pesos, os respectivos hashes SHA-256 e a configuração de entrada de cada modelo. No índice, guarde modelo e versão com os vetores. Uma mudança de pesos, dimensão ou pré-processamento exige medir novamente a relevância e reindexar os vetores afetados.

## Método

- **Amostra** — [Fashion-MNIST, licença MIT](https://github.com/zalandoresearch/fashion-mnist#license). Seleção determinística de 20 imagens de catálogo por classe na divisão de treino e 8 consultas por classe na divisão de teste. As seis classes foram camiseta/blusa, calça, pulôver, vestido, casaco e camisa. O total foi de 120 imagens de catálogo e 48 consultas. Cópias com pixels idênticos são descartadas, inclusive entre as divisões.
- **Relevância** — A classe anotada no conjunto de dados define se um resultado conta como relevante. Cada consulta tem 20 candidatos relevantes por construção. Os modelos recebem a mesma amostra e sua configuração de redimensionamento e normalização. A classificação usa cosseno exato com vetores normalizados e desempate pelo índice da imagem.
- **Ambiente** — Ryzen 5 5600G, Windows x64, Node.js 22.17.0 e ONNX Runtime 1.31.1, com dois threads de inferência e uma imagem por vez. As sessões rodaram em processos separados. A primeira rodada executou CLIP antes de SigLIP 2. A segunda inverteu a ordem.
- **Tempos** — Após quatro inferências de aquecimento, a latência por consulta inclui preparar os pixels já carregados, gerar o vetor, normalizá-lo e ordenar 120 candidatos em memória. A criação da sessão e a indexação ficam separadas. As faixas abaixo mostram o mínimo e o máximo medidos entre as duas rodadas.

## Resultados

As contagens de qualidade foram iguais nas duas rodadas de cada modelo.

| Métrica | CLIP ViT-B/32 | SigLIP 2 ViT-B/16 |
|---|---:|---:|
| Hit@1 | 31/48 · 64,6% | 21/48 · 43,8% |
| Hit@5 | 44/48 · 91,7% | 45/48 · 93,8% |
| Precisão@5 | 136/240 · 56,7% | 114/240 · 47,5% |
| Recall@5 | 136/960 · 14,2% | 114/960 · 11,9% |
| P50 por consulta | 44–74 ms | 136–153 ms |
| P95 por consulta | 50–87 ms | 155–254 ms |
| Pico de memória residente do processo | 238–244 MiB | 267–268 MiB |
| Criação da sessão, sem aquecimento | 289–526 ms | 358–412 ms |
| Geração dos 120 vetores do catálogo | 6,1–7,6 s | 17,1–23,3 s |
| CPU por 1.000 consultas, extrapolada | 90–128 s | 267–330 s |

Hit@5 mede a presença de pelo menos um resultado relevante entre os cinco. A precisão mede a fração desses cinco resultados que é relevante. O recall divide a quantidade recuperada pelos 20 candidatos relevantes existentes em cada consulta e, por isso, o teto deste ensaio para Recall@5 é 25%. O CLIP colocou 22 resultados relevantes a mais entre as 240 posições observadas. A diferença no Hit@5 foi de uma única consulta em 48. Em camiseta/blusa, o primeiro resultado correspondeu à classe em quatro consultas no CLIP e em nenhuma no SigLIP 2.

## Custo e limites

O ensaio local tem custo de processamento e armazenamento, sem cobrança de API de inferência. O tempo de CPU extrapolado equivale a **0,025–0,036 CPU-h** por 1.000 consultas para CLIP e **0,074–0,092 CPU-h** para SigLIP 2. Multiplique a faixa pela tarifa efetiva por CPU-h em um ambiente que cobre essa unidade. Provisionamento ocioso, fila, disco, tráfego e banco ficam fora desse cálculo. Para cada 1.000 imagens, os vetores `float32` ocupam aproximadamente 1,95 MiB e 2,93 MiB, respectivamente, antes do armazenamento adicional do banco e do índice.

As imagens são recortes em escala de cinza de 28 × 28 px. A classificação por categoria não mede recuperação do mesmo modelo de roupa nem considera cor, tecido, fotos de lojistas ou condições comerciais. A amostra também não testa consultas sem uma peça relevante no catálogo, pois todas têm 20 candidatas da classe. Os tempos excluem upload, fila, banco e tráfego e não estimam a latência sob concorrência. Antes da escolha para produção, compare os modelos em fotos autorizadas do domínio, com relevância julgada por lojistas, e meça cobertura e latência de ponta a ponta separadamente.

O Node.js já estava disponível neste ambiente e permitiu rodar o ensaio sem Docker. No EP04-03, a reprodutibilidade dos vetores e o custo da inferência devem ser conferidos no runtime Python do serviço.

[Reprodução local](../../experiments/visual-search/README.md) · [Resultados brutos das duas rodadas](./ep04-02-resultados.json)
