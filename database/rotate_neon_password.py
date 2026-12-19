import os
import secrets
import string
from urllib.parse import quote, urlsplit, urlunsplit
import psycopg
from psycopg import sql

old_url = os.environ["NEON_DATABASE_URL"]
parts = urlsplit(old_url)
new_password = "".join(secrets.choice(string.ascii_letters + string.digits + "-_~") for _ in range(40))
with psycopg.connect(old_url, autocommit=True) as conn:
    conn.execute(sql.SQL("ALTER ROLE {} WITH PASSWORD {}").format(sql.Identifier(parts.username), sql.Literal(new_password)))
new_netloc = f"{quote(parts.username)}:{quote(new_password, safe='')}@{parts.hostname}"
if parts.port:
    new_netloc += f":{parts.port}"
print(urlunsplit((parts.scheme, new_netloc, parts.path, parts.query, parts.fragment)))
