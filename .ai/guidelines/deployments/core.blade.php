# Deployment

- Production runs the Docker image built from the default (`production`) target of `Dockerfile`, published on Docker Hub as `academicosis/academico`. `docker-compose.yml` is for development only.
- See the README for single-institution and multi-tenant setups (landlord database, `academico:migrate`, `academico:tenant:*` commands).
