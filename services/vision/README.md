# Serviço privado de inferência visual

O serviço executa o encoder de imagens SigLIP 2 ViT-B/16 INT8 em CPU com duas threads e produz vetores normalizados de 768 dimensões. O peso ONNX fica em `private/visual-search/cache/siglip2-int8.onnx` e é montado somente para leitura. Use o [guia do benchmark](../../experiments/visual-search/README.md) para baixar os artefatos e o [manifesto](../../experiments/visual-search/artifacts.json) para verificar a origem e a licença. O serviço confere o SHA-256 antes de carregar o modelo.

Defina `VISION_INTERNAL_TOKEN` no `.env` com um token aleatório compartilhado entre PHP e Python. Use 64 caracteres hexadecimais gerados por uma fonte criptográfica. `VISION_INTERNAL_URL` aponta para `http://vision:8000` na rede do Compose. `VISION_MODEL_KEY` e `VISION_MODEL_VERSION` identificam o modelo esperado pelo Laravel e devem corresponder aos valores fixados no encoder. O serviço fica acessível somente na rede do Compose.

```powershell
docker compose --profile vision up -d --build --wait vision
docker compose --profile vision ps vision
```

## Contrato HTTP interno

Para manter fila e agendamento ativos no desenvolvimento, execute `docker compose --profile vision up -d --build vision visual-worker scheduler`. O worker atende primeiro as consultas visuais e depois a indexação. O serviço scheduler executa a indexação periódica e a limpeza de consultas expiradas.

`POST /internal/v1/embeddings/image` recebe `Authorization: Bearer <token>`, `Content-Type` com `image/jpeg`, `image/png` ou `image/webp` e os bytes da imagem no corpo. O limite é de 8 MiB e 20 milhões de pixels. O serviço verifica o formato decodificado e aceita imagens de quadro único.

Uma resposta `200` contém `model_key`, `model_version`, `dimension` e `vector`. O Laravel valida a identificação do modelo, a quantidade de valores, a validade numérica e a norma L2 unitária. O limite para conexão é de 1 segundo e para a chamada completa é de 5 segundos. O cliente executa uma tentativa por chamada.

| Status | Condição |
| --- | --- |
| `400` | Corpo vazio |
| `401` | Token ausente ou inválido |
| `413` | Corpo acima do limite de bytes |
| `415` | Tipo de mídia fora dos formatos aceitos |
| `422` | Imagem inválida, animada, acima do limite de pixels ou com formato diferente do declarado |
| `503` | Modelo indisponível, inferência ocupada ou erro de execução |

`GET /healthz` confirma que o processo responde. `GET /readyz` retorna `200` quando o modelo foi carregado e o token está configurado, ou `503` enquanto falta um desses requisitos.

## Indexação do catálogo

Aplique as migrations no PostgreSQL com pgvector. Em um ambiente com `QUEUE_CONNECTION=redis` e o serviço visual pronto, use os comandos abaixo para enfileirar as fotos e rodar o worker. O worker fica em execução até ser interrompido.

```powershell
docker compose exec -T app php artisan migrate
docker compose exec -T app php artisan search:index-images
docker compose exec -T app php artisan queue:work redis --queue=vision-index --timeout=20
```

Para indexar automaticamente novas fotos, substituições e ofertas que voltam a ficar elegíveis, execute `php artisan schedule:run` a cada minuto no ambiente da aplicação. No desenvolvimento, use `docker compose exec -T app php artisan schedule:work` em outro terminal. Com o token configurado, o agendador verifica o catálogo a cada cinco minutos. A busca textual funciona enquanto a fila é processada.

O worker confere a elegibilidade antes da inferência e antes de gravar o resultado. O PostgreSQL guarda um resultado por foto, modelo e versão. Somente linhas `ready` com o checksum atual da foto e a versão consultada servem à busca visual. Ao trocar o checkpoint, atualize a identidade do modelo no serviço e a configuração correspondente no Laravel, reinicie os processos de fila e agendamento e rode `search:index-images`. A varredura gera os resultados da nova versão e preserva os resultados das versões anteriores.

O job faz até três tentativas, com intervalos de 15 e 60 segundos. Após esgotá-las, a falha fica registrada no catálogo e em `queue:failed`. Depois de resolver a causa, `docker compose exec -T app php artisan search:index-images --retry-failed` reenfileira as fotos elegíveis que falharam para a versão configurada.

## Busca por imagem

O mesmo worker pode consumir a fila de consultas primeiro e a de indexação em seguida. Aplique a migration de `search_requests` antes de iniciar o worker.

```powershell
docker compose exec -T app php artisan queue:work redis --queue=vision-search,vision-index --timeout=20
```

`POST /api/v1/search/image` recebe a foto por formulário multipart no mesmo domínio, com cookie de sessão e token CSRF. O `Location` aponta para `GET /api/v1/search/{id}`, que retorna status e, quando a busca termina, as ofertas paginadas. Somente a sessão que enviou a foto acessa o resultado. A ordenação usa a menor distância cosseno entre as fotos atuais e autorizadas de cada oferta e o vetor temporário da consulta.

`SEARCH_TTL_HOURS` controla a expiração, entre 1 e 24 horas. O agendador executa `search:purge-expired` a cada minuto para apagar a foto e o vetor. O recibo permanece por até mais 24 horas para retornar `410` à mesma sessão, depois é removido. O agendador tenta novamente quando o armazenamento estiver indisponível. Os filtros, a paginação e os estados estão no [contrato HTTP](../../docs/openapi.yaml).

## Testes

Os testes de rotina usam um encoder simulado, sem download dos pesos. Para repetir a verificação com o modelo fixado, suba o serviço e execute o teste de inferência explícito. Ele gera duas imagens sintéticas e envia os bytes ao processo local.

```powershell
docker compose --profile vision run --rm --no-deps --build -T vision python -m unittest -v
docker compose --profile vision exec -T -e VISION_SMOKE_TEST=1 vision python -m unittest -v test_vision.SiglipSmokeTest
```
