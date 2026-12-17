# Medição da busca textual

Execute em ambiente local ou de homologação sob seu controle. Para avaliar a meta do piloto, use volume de catálogo, infraestrutura e termos que representem o uso esperado. Use termos genéricos, sem dados pessoais.

```bash
node experiments/search-load.mjs http://127.0.0.1:8080 30 3 "camiseta algodão" "vestido midi" "calça jeans"
```

Comece com uma rodada curta de aquecimento. Em seguida, repita a medição com o mesmo volume e concorrência e registre o commit, o tamanho do catálogo, a configuração do ambiente e os resultados. O script inclui apenas respostas bem-sucedidas no P95 e sinaliza falhas separadamente. Se houver HTTP 429, confira o limite de busca antes de interpretar a rodada.

O P95 relatado mede a resposta HTTP completa do ponto de vista do cliente. Para a meta de 700 ms do backend, compare também com a duração registrada no painel de métricas quando a EP06-02 estiver disponível, usando um ambiente sem tráfego concorrente para atribuir as amostras à rodada. O benchmark visual tem protocolo próprio em [EP04-06](ep04-06-protocolo.md).
