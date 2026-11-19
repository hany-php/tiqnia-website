# ADR-0005: FrankenPHP Docker Runtime & Host-Persistent `/opt/tiqnia` Layout

- **Status:** Accepted
- **Date:** 2026-11-19
- **Deciders:** Eng. Hany Hassan (Owner), Kickstart Architect

## Context
The application deploys to the owner's shared Hostinger VPS (`72.61.96.141`) where other projects already run behind **Docker + Traefik or Nginx Proxy Manager** on host ports `80` and `443`, and where `tiqniacom.com` currently suffers from an HTTPS redirect loop. The owner requires Docker deployment AND wants project source, media, and database stored in a fixed host directory for safety and manual recoverability if Docker breaks.

## Decision
1. Package PHP `8.4` and Caddy HTTP server in a single **`dunglas/frankenphp:1.13.5-php8.4-alpine`** container listening plain HTTP on internal port **`8080`** (`auto_https off` inside container), attached to the existing reverse-proxy Docker network (`DOCKER_PROXY_NETWORK`), with `512m` memory cap.
2. Keep host layout strictly fixed at **`/opt/tiqnia/`**: `/opt/tiqnia/app` (source), `/opt/tiqnia/.env`, `/opt/tiqnia/data` (bind-mounted to `/data` inside container for SQLite & uploads), and `/opt/tiqnia/backups`.

## Alternatives Considered
- **Two-container Nginx + PHP-FPM:** Extra container to manage, configure, and monitor with slightly higher memory overhead.
- **Docker named volumes only (`tiqnia_data:/data`):** Harder for the owner to inspect, edit, or rescue files via SSH/SFTP if Docker breaks (`var/lib/docker/volumes/...`).

## Consequences
- **Positive:** Single lean container; zero port `80/443` conflict with sibling VPS sites; clean separation of TLS termination at Traefik/NPM eliminates internal redirect loops; host files stay editable directly on disk.
- **Negative / risks:** Bind-mount UID/GID permissions must match container user cleanly on Linux host.
- **Follow-ups:** Verify exact VPS proxy network name read-only via SSH before `Phase 6`.
