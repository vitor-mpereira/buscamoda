\set ON_ERROR_STOP on
\getenv app_password DB_PASSWORD
CREATE EXTENSION IF NOT EXISTS vector;
CREATE ROLE buscamoda LOGIN PASSWORD :'app_password';
GRANT USAGE, CREATE ON SCHEMA public TO buscamoda;
