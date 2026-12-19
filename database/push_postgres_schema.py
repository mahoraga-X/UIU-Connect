"""Apply database/schema.postgresql.sql to Neon/PostgreSQL using NEON_DATABASE_URL."""
import os
import sys
import psycopg

url = os.environ.get("NEON_DATABASE_URL")
if not url:
    sys.exit("Set NEON_DATABASE_URL before running this script.")

schema_path = os.path.join(os.path.dirname(__file__), "schema.postgresql.sql")
with open(schema_path, encoding="utf-8") as fh:
    schema_sql = fh.read()

with psycopg.connect(url) as conn:
    with conn.cursor() as cur:
        cur.execute(schema_sql)
        tables = cur.execute(
            "SELECT table_name FROM information_schema.tables "
            "WHERE table_schema = 'public' AND table_type = 'BASE TABLE' "
            "ORDER BY table_name"
        ).fetchall()

print(f"Applied PostgreSQL schema: {len(tables)} tables.")
