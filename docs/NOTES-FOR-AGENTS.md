# Notes for AI / agents

Short reference for anyone (human or AI) working in this repo.

## Project

- **Name:** DBT Search (with space). Searchable directory of certified DBT providers in Minnesota; surfaces availability first.
- **Stack:** Craft CMS 5 at repo root (docroot `web/`), Twig templates, MySQL 8, frontend assets in `frontend/` built into `web/css/`.

## Branches

- **`develop`** — Integration branch for Craft. Branch off here; PRs target `develop` (CI). Merging auto-deploys staging ([dev.dbtsearch.org](https://dev.dbtsearch.org)). Local: `ddev start`, [https://dbtsearch.ddev.site](https://dbtsearch.ddev.site). See [STACK-REWRITE-SETUP.md](STACK-REWRITE-SETUP.md).
- **`main`** — Production promotion from `develop`. Craft is the live stack. Pushing `main` does not deploy; production is the manual **Deploy Production** workflow only.
- **`legacy`** — Old React + Express + Postgres app. Checkout only if you need that stack.
- **`archive/develop-vue-spa`** — Archived Vue SPA (reference only).

## Key docs

| Doc | Purpose |
|-----|---------|
| [README.md](../README.md) | Project summary and how to run Craft locally. |
| [ROADMAP.md](ROADMAP.md) | Current status and milestones. |
| [_README/notes/](../_README/notes/) | Architecture plans and decision notes (e.g. stale-location reminders). |
| [STACK-REWRITE-SETUP.md](STACK-REWRITE-SETUP.md) | Craft + MySQL 8 in DDEV; root-level Craft setup. |
| [HOSTING.md](HOSTING.md) | Hosting plan: Cloudways, lightweight Craft. |
| [deploy-cloudways.md](deploy-cloudways.md) | Cloudways Git deploy, GitHub Actions, and Mighty Migration (`pnpm mm`) roles. |
| [STAGING-dev.dbtsearch.org.md](STAGING-dev.dbtsearch.org.md) | Staging app runbook (dev.dbtsearch.org). |

## Tracking

- Work is tracked in **GitHub Issues** (no Linear). Use issue numbers in commit messages (e.g. `#12`).

## Conventions

- **Craft lives at repo root** — no `cms/` or `app/` prefix. Docroot is `web/`.
- **Env:** Use Craft-standard `CRAFT_*` vars. Templates: `.env.example.dev`, `.env.example.staging`, `.env.example.production`. Local `.env` is gitignored.
- **Naming:** Prefer “DBT Search” (with space) in prose; code/URLs may still use “dbtsearch” where that’s the identifier.
- **Code deploy:** GitHub Actions (`.github/workflows/`) → Cloudways Git webhook; branch `develop` → staging.
- **DB/assets sync:** `pnpm mm` (Mighty Migration, `scripts/migrate/`, gitignored `.cfg`) — prod → local/staging only; never staging → prod. Not run in CI.
- **Post-deploy on Cloudways:** handled by deploy hook script (`composer install`, `php craft up`, backups, `clear-caches/all`); see [deploy-cloudways.md](deploy-cloudways.md).

This project is AI-assisted; docs and code can have mistakes. Review and test changes.
