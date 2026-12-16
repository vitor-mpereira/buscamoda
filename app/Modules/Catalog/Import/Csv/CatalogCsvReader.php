<?php

namespace App\Modules\Catalog\Import\Csv;

class CatalogCsvReader
{
    public const MAX_ROWS = 200;

    public const MAX_KIB = 2048;

    private const COLUMNS = [
        'external_sku', 'title', 'category_slug', 'description', 'color', 'material', 'size_info',
        'unit_price_cents', 'min_order_qty', 'availability', 'observed_at', 'image_reference', 'source_url',
    ];

    /** @return list<array{line: int, data: array<string, string|null>|null}> */
    public function read(string $content): array
    {
        if (strlen($content) > self::MAX_KIB * 1024) {
            throw new InvalidCatalogCsv(1, 'O arquivo excede o limite de 2 MB.');
        }

        if (! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            throw new InvalidCatalogCsv(1, 'Envie um CSV de texto em UTF-8.');
        }

        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $stream = fopen('php://memory', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Não foi possível abrir o leitor do catálogo.');
        }

        try {
            fwrite($stream, $content);
            rewind($stream);
            $rows = [];
            $line = 1;

            while (($start = ftell($stream)) !== false && ($values = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $record = rtrim(substr($content, $start, (int) ftell($stream) - $start), "\r\n");
                $column = '(?:"[^"]*+(?:""[^"]*+)*+"|[^",\r\n]*+)';
                if (preg_match('/\A'.$column.'(?:,'.$column.')*\z/', $record) !== 1) {
                    throw new InvalidCatalogCsv($line, 'Aspas inválidas. Revise a formatação do CSV e reenvie o arquivo.');
                }

                $recordLine = $line;
                $line += substr_count($record, "\n") + 1;

                if ($recordLine === 1) {
                    if ($values !== self::COLUMNS) {
                        throw new InvalidCatalogCsv(1, 'Cabeçalho inválido. Use as 13 colunas do modelo, na ordem indicada.');
                    }

                    continue;
                }

                if ($values === [null]) {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw new InvalidCatalogCsv($recordLine, 'Divida o arquivo em lotes de até '.self::MAX_ROWS.' ofertas.');
                }

                $rows[] = [
                    'line' => $recordLine,
                    'data' => count($values) === count(self::COLUMNS)
                        ? array_combine(self::COLUMNS, array_map(fn (?string $value): ?string => trim($value ?? '') === '' ? null : trim($value), $values))
                        : null,
                ];
            }

            if ($rows === []) {
                throw new InvalidCatalogCsv(1, 'O arquivo precisa conter o cabeçalho e pelo menos uma oferta.');
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }
}
