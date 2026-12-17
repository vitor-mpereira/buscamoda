# Experimento EP04-02

O experimento compara os encoders visuais CLIP ViT-B/32 e SigLIP 2 ViT-B/16, com os pesos ONNX INT8 e somente CPU. O [relatório](../../docs/benchmarks/ep04-02-busca-visual.md) descreve os resultados e o que falta medir com o catálogo real.

Use Node.js 22 ou posterior. A partir da raiz do projeto, execute no PowerShell.

```powershell
Set-Location experiments/visual-search
npm.cmd ci
npm.cmd test
npm.cmd run fetch-artifacts
npm.cmd run bench:clip
npm.cmd run bench:siglip2
```

Execute os dois benchmarks em sequência para comparar os tempos sem concorrência entre os modelos. As revisões, os tamanhos, os hashes SHA-256 e os parâmetros de entrada estão no [manifesto](artifacts.json). As imagens e os pesos são lidos do cache `private/visual-search/cache`, ignorado pelo Git. As duas execuções gravam seus respectivos resultados em JSON nessa mesma pasta.

O ensaio verifica os arquivos antes da inferência e mantém as imagens no computador. Os downloads públicos são feitos na etapa `fetch-artifacts`. O benchmark valida o formato e a dimensão do vetor e usa similaridade por cosseno com os vetores normalizados.

## Avaliação no domínio

O avaliador do EP04-06 recebe um JSON privado com os julgamentos e rankings produzidos pelo catálogo autorizado. Ele não lê nem copia fotos. Consulte o [protocolo](../../docs/benchmarks/ep04-06-protocolo.md) antes de preparar os dados.

```powershell
npm.cmd test
npm.cmd run evaluate -- C:\caminho-privado\rodada.json
```

O resumo é escrito na saída padrão. Redirecione-o apenas para o local privado definido para a rodada; referências de autorização, consultas e julgamentos não devem ser versionados.
