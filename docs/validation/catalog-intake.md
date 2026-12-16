# BuscaModa Atacado — Como enviar uma amostra do catálogo

Baixe o [modelo CSV em branco](./catalog-template.csv). Use um arquivo por fornecedor e uma linha por oferta. Se já tiver outra planilha, envie primeiro apenas os nomes das colunas para combinarmos a correspondência.

## Preparação

- Salve em UTF-8 com vírgula como separador. Preserve a ordem e os nomes das 13 colunas. Use aspas duplas ao redor de textos com vírgulas. Importe a coluna de código como texto para preservar zeros à esquerda.
- Informe separadamente o nome do fornecedor, a localização, o canal oficial, a versão do lote e as condições gerais de compra. Não inclua dados de clientes ou senhas.
- Combine um canal privado de envio. Inclua apenas fotos autorizadas, com nomes únicos no lote. Confira se cada referência corresponde à peça certa.

| Coluna | Como preencher |
|---|---|
| external_sku | Código estável da oferta no fornecedor. Se não existir, deixe vazio e avise a equipe |
| title | Nome da peça |
| category_slug | Código da categoria combinado com a equipe |
| description | Descrição e condições específicas, inclusive restrições de grade ou kit |
| color | Cor informada |
| material | Tecido ou composição conhecida |
| size_info | Tamanhos ou grade |
| unit_price_cents | Preço por peça em centavos inteiros. R$ 34,90 corresponde a 3490. Deixe vazio se só houver valor do kit sem preço unitário confirmado |
| min_order_qty | Pedido mínimo em peças, inteiro positivo. Se o mínimo for apenas em reais, deixe vazio e detalhe a condição na descrição |
| availability | available para disponível, unavailable para indisponível ou unknown para disponibilidade não confirmada |
| observed_at | Data e hora da informação com fuso, por exemplo 2026-12-15T14:30:00-03:00. Não substitua uma data desconhecida pela data de envio |
| image_reference | Nome de uma foto principal enviada no lote ou identificador de arquivo já autorizado |
| source_url | Página de origem autorizada, se houver. Não envie links privados com credenciais |

**Exemplo fictício de uma linha**, separado do arquivo de envio para evitar importação acidental. A categoria é ilustrativa.

```csv
REG-001,Regata areia,blusas,"Alça larga, corte reto",Areia,Algodão,P ao G,3490,6,unknown,2026-12-15T14:30:00-03:00,reg-001.jpg,
```

## Conferência pela equipe

### Importação no BuscaModa

O painel recebe arquivos de até 2 MB e 200 ofertas por lote. O fornecedor precisa estar ativo e com autorização vigente. Linhas inválidas ficam separadas no relatório. Um cabeçalho incorreto, a codificação inválida ou aspas que impedem localizar os registros rejeitam o arquivo inteiro.

- O SKU é comparado como texto, com distinção entre maiúsculas e minúsculas e preservação dos zeros iniciais. SKUs repetidos no mesmo lote são rejeitados.
- Para criar ofertas sem SKU, o administrador confirma que são novas no envio. Cada oferta aceita recebe um código estável com prefixo `~BM-`, reservado ao BuscaModa. Copie o código do relatório para `external_sku` em envios futuros. O conteúdo do lote identifica reenvios idênticos. Preço, foto e posição da linha não identificam uma oferta.
- Ao preparar um CSV para o painel, deixe `image_reference` vazio para ofertas novas. Depois de enviar a foto na tela da oferta, use a referência exibida no painel, como `foto:123`, se precisar informá-la em uma atualização. O importador confere se a foto está autorizada e já pertence àquela oferta. Ele não baixa arquivos de listas de nomes ou endereços externos.
- Reprocessar um lote reaplica somente as linhas rejeitadas, quando uma dependência como a categoria já foi corrigida. Para corrigir o próprio CSV, envie outro arquivo. Ao incluir linhas aceitas do lote anterior, preserve seus SKUs ou códigos internos.
- Cada linha válida descreve os dados completos da oferta. Campos opcionais vazios são gravados como ausentes. Se a intenção for manter um preço, mínimo ou atributo já cadastrado, inclua o valor na linha.
- Cada arquivo pode representar parte do catálogo. Uma oferta ausente do arquivo conserva seu estado e deve ser pausada ou arquivada explicitamente quando necessário.

- Valide a autorização, a origem das fotos e a versão do lote antes do uso. A URL serve para rastrear a origem. Não baixe imagens automaticamente.
- Confira cabeçalho, categoria, título, datas, números, disponibilidade, fotos e códigos repetidos por fornecedor. Registre linha, campo, motivo e correção solicitada. Separe linhas com pendências e devolva o relatório em canal privado.
- Sem SKU, atribua um código interno persistente e mantenha o vínculo privado com a referência acordada com o fornecedor. Se não for possível reconhecer a oferta em um reenvio, peça confirmação antes de atualizar ou duplicar. Não use a posição da linha, o preço ou a foto como identificador.
- Preserve valores desconhecidos como ausentes. Não converta o total de uma grade em preço unitário por conta própria. Se o mínimo for misto ou houver outra condição que o campo numérico não represente sozinho, preserve a explicação junto da oferta e confirme a interpretação antes de comparar.
- Para o teste manual, exclua ofertas vencidas, retiradas ou indisponíveis. Uma data de observação não comprova reconfirmação. A entrega da planilha não publica nenhuma oferta.
