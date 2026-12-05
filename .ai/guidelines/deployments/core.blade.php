# Deployment

- Production runs the Docker image built from the default (`production`) target of `Dockerfile`, published on Docker Hub as `academicosis/academico`. `docker-compose.yml` is for development only.
- See `docs/hosting/multi-tenancy.md` for multi-tenant setups (landlord database, `academico:migrate`, `academico:tenant:*` commands), and `docs/hosting/upgrading-from-backpack.md` for upgrades of pre-2026 installs.
