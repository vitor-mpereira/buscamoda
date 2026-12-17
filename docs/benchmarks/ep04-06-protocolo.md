# EP04-06 — Protocolo técnico de avaliação visual

Este protocolo separa a infraestrutura de avaliação da evidência comercial. O repositório contém o avaliador e seus testes sintéticos, mas não contém fotos, referências de autorização, IDs reais nem julgamentos de lojistas. O ticket só pode ser concluído depois de uma rodada autorizada com 50–100 consultas reais.

## Preparação da rodada

1. Defina um identificador da rodada e fixe `model.key` e `model.version` exatamente como usados na indexação.
2. Mantenha fotos e referências de autorização em armazenamento privado. O JSON usa apenas um ID opaco por consulta e uma referência interna não sensível.
3. Separe as consultas antes de analisar resultados: `calibration` serve para decisões como limiar e `evaluation` mede a configuração final. Não mova casos entre grupos após observar o ranking.
4. Para cada consulta, registre todas as ofertas julgadas úteis em `relevant_offer_ids`, o ranking retornado em `ranked_offer_ids` e a latência de ponta a ponta em `latency_ms`.
5. Quando não existir candidata útil, mantenha `relevant_offer_ids` vazio e classifique `negative_reason`: `catalog_absent`, `irrelevant_results`, `commercial_mismatch` ou `timeout`.

Formato de entrada, armazenado fora do Git:

```json
{
  "schema_version": 1,
  "benchmark_id": "rodada-opaca",
  "model": { "key": "siglip2-base-patch16-224-int8", "version": "versao-fixada" },
  "queries": [
    {
      "id": "consulta-opaca",
      "split": "evaluation",
      "authorization_reference": "referencia-privada",
      "relevant_offer_ids": ["oferta-opaca-a"],
      "ranked_offer_ids": ["oferta-opaca-b", "oferta-opaca-a"],
      "latency_ms": 1250,
      "negative_reason": null
    }
  ]
}
```

Execute em `experiments/visual-search`:

```text
npm run evaluate -- /caminho/privado/rodada.json
```

## Métricas e decisão

O relatório mantém `calibration` e `evaluation` separados e calcula:

- `hit_at_5`: proporção de consultas com candidata útil no catálogo que recuperou ao menos uma delas nas cinco primeiras posições;
- `coverage`: proporção de todas as consultas que recuperou uma candidata útil nas cinco primeiras posições;
- `precision_at_5`: fração dos resultados retornados nas cinco primeiras posições julgada útil;
- `mrr_at_5`: posição média recíproca da primeira candidata útil;
- `latency_p95_ms`: percentil 95 da latência de ponta a ponta;
- contagem dos motivos negativos, para não confundir catálogo insuficiente com modelo ruim.

As metas piloto permanecem Hit@5 de pelo menos 70%, cobertura de pelo menos 60% e P95 de até 5 segundos. Um limiar de similaridade só deve entrar na aplicação após ser escolhido no grupo de calibração e confirmado no grupo de avaliação. O valor bruto de similaridade não deve ser apresentado como probabilidade.

## Fallback da aplicação

Uma consulta visual com estado `failed` ou concluída sem ofertas retorna `data.fallback` com `type: text_search`, mensagem em português e a URL da busca textual. O frontend do EP05 deve oferecer essa ação sem inventar termos a partir da foto. A busca textual continua independente do serviço de inferência.
