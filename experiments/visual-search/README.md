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
