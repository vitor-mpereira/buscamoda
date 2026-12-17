import { readFile } from 'node:fs/promises'
import { evaluateDocument } from './evaluation.mjs'

const path = process.argv[2]
if (!path) throw new Error('Informe o arquivo JSON do benchmark.')
const document = JSON.parse(await readFile(path, 'utf8'))
console.log(JSON.stringify(evaluateDocument(document), null, 2))
