# Put HasilSegar on a server

You need Docker with the Compose plugin, and a domain name. The images build on the server.

**Size:** 2 CPUs and 2 GB of memory are enough for a demo and light use. In a test on 2 CPU cores with 20 people browsing at once, all containers together used about 350 MB, and 95% of pages opened within 0.2 seconds. They are limited to about 1.4 GB. On a 2 GB server, add 2 GB of swap first, because building needs more memory than running.

## 1. Start it

```bash
git clone https://github.com/sufi96/hasilsegar.git
cd hasilsegar
cp deploy.env.example .env
nano .env          # fill in APP_URL, APP_KEY, DB_PASSWORD and DEMO_MODE
docker compose -f compose.prod.yaml up -d --build
docker compose -f compose.prod.yaml ps
```

The database tables are created on the first start.

## 2. Connect your domain

Pick one.

- **You already have a proxy or tunnel** (Nginx Proxy Manager, Traefik, Caddy, Cloudflare Tunnel): send the domain to `http://127.0.0.1:8080`. If the proxy runs on another machine, set `APP_BIND` in `.env`, and let only the proxy reach that port.
- **You have no proxy, and ports 80 and 443 are free:** set `DOMAIN` in `.env`, then run `docker compose -f compose.prod.yaml --profile https up -d`. The HTTPS certificate is automatic.

HTTPS is required. Logins use secure cookies, and phone cameras only work on HTTPS.

## 3. Choose demo or real use

- `DEMO_MODE=true` loads made-up data. **Anyone who opens the site can log in as any role, including admin, and reset the data.** Use it for a presentation, then turn it off or put a password on the proxy.
- `DEMO_MODE=false` starts with no accounts. Create the first admin:

```bash
docker compose -f compose.prod.yaml exec app php artisan app:create-admin
```

Do not switch a site from demo to real use with the same database: the demo accounts would stay. Start again with an empty database.

## 4. Look after it

```bash
# Update to the newest version
git pull && docker compose -f compose.prod.yaml up -d --build

# Read the logs
docker compose -f compose.prod.yaml logs -f app scheduler

# Back up the database
docker compose -f compose.prod.yaml exec -T db sh -c 'MYSQL_PWD=$MYSQL_PASSWORD mysqldump --no-tablespaces -uhasilsegar hasilsegar' > backup.sql
```

Keep the `scheduler` container running. It closes orders at 10:00 pm and settles deliveries at 2:00 pm.

`docker compose down` keeps the data. Adding `-v` **deletes the database and photos**.
