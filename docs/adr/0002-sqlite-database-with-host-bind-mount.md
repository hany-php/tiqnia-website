# ADR-0002: SQLite (WAL Mode) with Host Bind-Mount Persistence

- **Status:** Accepted
- **Date:** 2026-11-19
- **Deciders:** Eng. Hany Hassan (Owner), Kickstart Architect

## Context
The site is a corporate website and CMS with low-to-medium write concurrency (admin content edits + visitor contact form submissions) running on a shared VPS. The owner requires simple host-level backups and the ability to inspect/preserve all project files in a fixed server directory in case Docker fails.

## Decision
Use **SQLite (`WAL` journal mode)** stored at `/opt/tiqnia/data/database/database.sqlite` on the VPS host and bind-mounted into the container at `/data/database/database.sqlite`.

## Alternatives Considered
- **PostgreSQL / MySQL in a second container:** Adds ~150–300 MB permanent RAM usage on a shared VPS, extra container orchestration, and binary dump steps, with no practical throughput benefit for a corporate CMS.

## Consequences
- **Positive:** Zero extra database container RAM overhead; entire project state (`.env` + SQLite file + uploaded WebP media) sits cleanly inside `/opt/tiqnia/`; trivial rollback and restore drills.
- **Negative / risks:** Requires atomic `.backup` snapshots (`sqlite3 ... ".backup ..."`) instead of copying a live file under writes, and requires keeping single-container deployment (no multi-replica horizontal scaling on SQLite).
- **Follow-ups:** Implement `PRAGMA journal_mode=WAL; PRAGMA synchronous=NORMAL; PRAGMA foreign_keys=ON;` in Laravel DB config and `scripts/backup.sh`.
