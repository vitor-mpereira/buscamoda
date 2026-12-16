<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION catalog_search_normalize(value text) RETURNS text
            LANGUAGE sql IMMUTABLE STRICT PARALLEL SAFE
            AS $$
                SELECT translate(
                    lower(normalize(value)),
                    'áàâãäéèêëíìîïóòôõöúùûüçñ',
                    'aaaaaeeeeiiiiooooouuuucn'
                )
            $$
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE offers ADD COLUMN search_document tsvector GENERATED ALWAYS AS (
                setweight(to_tsvector('pg_catalog.portuguese'::regconfig, catalog_search_normalize(title)), 'A') ||
                setweight(to_tsvector('pg_catalog.portuguese'::regconfig, catalog_search_normalize(
                    coalesce(color, '') || ' ' || coalesce(material, '')
                )), 'B') ||
                setweight(to_tsvector('pg_catalog.portuguese'::regconfig, catalog_search_normalize(coalesce(description, ''))), 'C')
            ) STORED
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE categories ADD COLUMN search_document tsvector GENERATED ALWAYS AS (
                to_tsvector('pg_catalog.portuguese'::regconfig, catalog_search_normalize(name))
            ) STORED
            SQL);

        DB::statement('CREATE INDEX offers_search_document_gin ON offers USING gin (search_document)');
        DB::statement('CREATE INDEX categories_search_document_gin ON categories USING gin (search_document)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE categories DROP COLUMN search_document');
        DB::statement('ALTER TABLE offers DROP COLUMN search_document');
        DB::statement('DROP FUNCTION catalog_search_normalize(text)');
    }
};
