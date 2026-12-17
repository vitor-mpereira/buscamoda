# Deploy e restauração

## Ensaio local do PostgreSQL

Depois de rodar a suíte de integração para preparar `buscamoda_test`, execute na raiz:

```bash
bash infra/postgres/rehearse-restore.sh
```

O script lê exclusivamente `buscamoda_test`. Ele transmite o dump para um PostgreSQL 17 com pgvector, sem rede, e restaura em um banco temporário. Ao final, verifica as tabelas de migrações, ofertas e métricas e a disponibilidade do tipo vetorial. O container é descartado. Um catálogo vazio confirma a restauração do esquema. Valide também contagens e amostras com dados representativos antes do primeiro deploy.

## Fluxo integrado

A suíte PostgreSQL executada na CI verifica a jornada de publicação com foto, busca e detalhe públicos, denúncia por um visitante e revisão por um administrador. O teste também verifica que o evento de moderação entra na auditoria e que a oferta continua publicada.

Com a aplicação em execução, use Chromium e Node para verificar a renderização da home, busca, página de privacidade e tela de login ao tentar acessar as métricas como visitante:

```bash
bash infra/browser-smoke.sh http://127.0.0.1:8080
```

Se Chromium estiver em outro caminho, passe `BROWSER_BIN=/caminho/para/chromium`.

## Antes de publicar

- Configure homologação separada com banco, cache, armazenamento, credenciais e domínio próprios. Mantenha a indexação desativada enquanto valida o ambiente.
- Identifique a revisão em execução e prepare backup criptografado do PostgreSQL e das mídias duráveis. Preserve o vínculo entre registros e arquivos. Comprima o período entre as capturas suspendendo gravações ou use snapshots coordenados. Mantenha as chaves de restauração em armazenamento de segredos.
- Restaure o backup de homologação em destinos isolados. Verifique contagens, fotos de ofertas, login administrativo e uma busca. Defina a retenção e registre a duração do ensaio.
- Após publicar a revisão e aplicar as migrações, reinicie os workers. Confira o health check, o login, a busca textual, a busca por foto, uma oferta e a fila de denúncias. Ative indexação pública somente após validar domínio e sitemap.
- Em caso de falha, interrompa gravações e confirme se a versão anterior aceita o esquema migrado. Se for preciso restaurar, use o backup correspondente do banco e das mídias em um destino separado antes de redirecionar o tráfego. Registre o ponto de recuperação e a possível perda de alterações posteriores.
