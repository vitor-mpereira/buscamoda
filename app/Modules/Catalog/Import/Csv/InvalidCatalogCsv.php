<?php

namespace App\Modules\Catalog\Import\Csv;

use RuntimeException;

class InvalidCatalogCsv extends RuntimeException
{
    public function __construct(public readonly int $csvLine, string $message)
    {
        parent::__construct($message);
    }
}
