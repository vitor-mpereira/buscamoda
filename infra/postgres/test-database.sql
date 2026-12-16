\set ON_ERROR_STOP on
SELECT 'CREATE DATABASE buscamoda_test OWNER buscamoda'
WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname = 'buscamoda_test')
\gexec
\connect buscamoda_test
CREATE EXTENSION IF NOT EXISTS vector;
