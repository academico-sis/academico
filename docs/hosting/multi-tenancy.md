# Serving several institutions

An install serves a single institution by default. To serve several, each with its own database, files and domains, set `LANDLORD_DB_DATABASE` to a separate database that holds the list of institutions (the *tenants*) and their domains. The `DB_*` user needs the right to create databases: each institution gets its own database on the same server.

```bash
# Create the landlord tables (and, later, run every migration after an upgrade)
php artisan academico:migrate --force

# Create an institution: its database, files folder, domain and first administrator, who receives a link to choose a password
php artisan academico:tenant:create "Example School" school.example.org --admin-email=admin@example.org --admin-firstname=Jane --admin-lastname=Doe

# Add another domain, make it the primary one (used in links and emails), or remove one
php artisan academico:tenant:domain "Example School" www.example-school.org --primary
php artisan academico:tenant:domain "Example School" school.example.org --remove

# List the institutions
php artisan academico:tenant:list

# Run a command for one institution, or for all of them without --tenant
php artisan tenants:artisan "academico:resync-coursetimes 12" --tenant=1
```

- Each domain must point to the server. Requests on a host name that matches no institution get a 404, unless `TENANCY_DEFAULT_TENANT` names an institution to use instead.
- One scheduler (`php artisan schedule:run` every minute) and one queue worker serve all institutions. Scheduled tasks run for each institution at its time, in its timezone. The queue and the cache are stored in the landlord database.
- The files of each institution are in `storage/tenants/<ID>`.
- Set the database with `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD`: `DB_URL` is refused, because a database named in it would win over the database of each institution. The file cache store is refused as well, because it would share cached data between institutions.
- `academico:migrate` goes on with the other institutions when the migrations of one fail, and then exits with an error.

A single-institution install needs none of this: its database also holds the landlord tables, and its one institution answers on any host name.

## Behind Traefik

One web container serves all institutions, so its routes are best kept in a [file provider](https://doc.traefik.io/traefik/providers/file/) configuration rather than in Docker labels: Traefik reloads the file when it changes, without recreating the container. When you add an institution, add its domains to the file; Traefik then requests their certificates.

```yaml
# traefik/dynamic/academico.yml, loaded with
#   --providers.file.directory=/dynamic
#   --providers.file.watch=true
http:
  routers:
    academico-example-school:
      rule: Host(`school.example.org`) || Host(`www.example-school.org`)
      entryPoints: [websecure]
      service: academico
      tls:
        certResolver: letsencrypt
  services:
    academico:
      loadBalancer:
        servers:
          - url: http://academico:80
```

Redirect HTTP to HTTPS on the `web` entry point (`--entrypoints.web.http.redirections.entrypoint.to=websecure`), or add an HTTP router with a `redirectScheme` middleware.

```yaml
services:
  academico:
    image: academicosis/academico:latest
    # The server starts even when the migrations of one institution fail: the others stay online
    command: sh -c 'php artisan academico:migrate --force; php artisan optimize && frankenphp run --config /etc/caddy/Caddyfile'
    env_file: .env
    environment:
      SERVER_NAME: ":80"    # Traefik handles HTTPS
    volumes:
      - ./storage:/app/storage

  academico-scheduler:
    image: academicosis/academico:latest
    command: sh -c 'while true; do php artisan schedule:run --no-interaction; sleep 60; done'
    env_file: .env
    volumes:
      - ./storage:/app/storage

  academico-worker:
    image: academicosis/academico:latest
    command: php artisan queue:work --tries=3 --timeout=60
    env_file: .env
    volumes:
      - ./storage:/app/storage
```

- One web container, one scheduler and one worker serve all institutions. The storage folder must be writable by `www-data` (UID 33).
- The web container runs the migrations of every institution when it starts. If those of one institution fail, the error is in the container logs (`docker compose logs academico`); fix the cause, then run `php artisan academico:migrate --force` again.
- Set `TRUSTED_PROXIES=*` when the application container publishes no port and can only be reached through Traefik, so that the client IP addresses and HTTPS links are right.
- The database user creates one database per institution, named after `TENANCY_DATABASE_PREFIX` (`academico_` by default) and the institution. With MariaDB, this grant lets it create and use the databases whose name starts with the prefix. Choose a prefix that no other database on the server uses, since the grant covers all of them, and name the landlord database with it, for example `academico_landlord`.

```sql
GRANT ALL PRIVILEGES ON `academico\_%`.* TO 'academico'@'%';
```

