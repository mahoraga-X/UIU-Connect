import os
import psycopg

with psycopg.connect(os.environ["NEON_DATABASE_URL"]) as conn:
    rows = conn.execute("SELECT table_name,column_name FROM information_schema.columns WHERE table_schema='public' ORDER BY table_name,ordinal_position").fetchall()
    print("\n".join(f"{table}.{column}" for table, column in rows) or "No public tables")
