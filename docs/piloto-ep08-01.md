# EP08-01 — Piloto do BuscaModa

## Ensaio local

Se ainda não houver catálogo autorizado, carregue as dez peças fictícias com ilustrações e preços simulados:

```bash
docker compose exec -T app php artisan db:seed --class=PilotDemoSeeder
```

Procure por `simulação`, `linho` ou `vestido midi` e abra o perfil do fornecedor de demonstração em `/fornecedores/simulacao-piloto`. Essas peças servem para testar navegação, busca textual e denúncia. A avaliação de relevância da busca visual precisa de fotos reais autorizadas.

1. Selecione um catálogo autorizado com ofertas vigentes, fotos, preços ou indicação de consulta e canais de contato revisados.
2. Teste a busca textual e por foto com casos conhecidos, incluindo uma peça sem correspondência. Confirme que os resultados abrem a oferta e mostram as condições e o canal do fornecedor.
3. Registre feedback de utilidade e uma denúncia fictícia. Confira no painel administrativo a atualização das métricas e revise a denúncia.
4. Use um ambiente acessível aos participantes para o piloto com lojistas. Confira busca, fila e privacidade nesse ambiente antes de convidá-los.

## Sessão com o lojista

Peça que o participante procure uma peça que compraria para sua loja, experimente a busca por texto e por foto autorizada e escolha uma oferta que consideraria. Observe se encontra algo útil, se entende preço e pedido mínimo e se consegue localizar o contato. Ao final, pergunte o que faltou, se voltaria a usar o BuscaModa e quanto pagaria. Use um código de participante nos registros e evite guardar fotos ou dados pessoais nas anotações.

## Indicadores e decisão

| Indicador | Como medir |
|---|---|
| Participação | Contar lojistas convidados que efetivamente participaram e lojistas que usaram o sistema ao menos uma vez na semana. A proposta inicial é 20 participantes e 5 ativos semanalmente. |
| Utilidade | Registrar avaliações positivas sobre o total de avaliações, junto com os principais motivos de insatisfação. |
| Qualidade visual | Aplicar o [protocolo de avaliação](benchmarks/ep04-06-protocolo.md) para Hit@5 e cobertura. |
| Contato | Comparar cliques de contato e consultas no mesmo período. O clique indica interesse. |
| Desempenho | Registrar P95 por tipo de busca, falhas e tamanho do catálogo durante o período. |
| Intenção de pagar | Registrar quantos lojistas declararam que pagariam, a faixa indicada e as condições. A proposta inicial é ao menos 5. |

Ao encerrar a rodada, registre período, versão, números absolutos, percepções recorrentes e limitações da amostra. Decida se vale avançar, ajustar e repetir, ou pausar. Documente a evidência que sustenta a decisão e quem fica responsável pelo próximo passo.
