# 🦸🏻‍♀️ Mighty Migration

DB & asset sync for **Craft CMS** across **production**, **local DDEV**, and **dev**.
Pull from production or dev into local DDEV; push from local to dev only — production is never a write target.

`mm` is a set of dependency-free Python 3 CLI scripts that install into any Craft project at `scripts/migrate/`. Contractors and full-time devs alike use `mm`; only full-time devs use the internal fleet tool `mc` (Mighty Command).

## 📚 Documentation

Full docs run locally with live search:

```bash
pnpm docs   # http://localhost:3366
```

The docs live in [`_README/`](_README/):

- [Getting Started](_README/getting-started.md) — install, registry auth, SSH, setup wizard
- [Commands](_README/commands.md) — full command + flag reference
- [Workflows](_README/workflows.md) — common recipes
- [Playbooks](_README/playbooks/README.md) — safe refresh, recover from a bad sync, diagnose a failed sync
- [Contractor Onboarding](_README/contractors.md) — feasibility + provisioning checklist
- [Troubleshooting](_README/troubleshooting.md) — Cloudways, SSH, Craft version drift
- [Why Mighty Migration](_README/why.md) — rationale / TL;DR
- [Roadmap](_README/roadmap.md)

## ⚡ Quick start

```bash
# 1. One-time registry auth (per machine) — needs a GitHub PAT with read:packages
npm config set //npm.pkg.github.com/:_authToken ghp_YOUR_TOKEN

# 2. Install into a project (add .npmrc with @mightycitizen registry first)
npx @mightycitizen/mighty-migration@latest

# 3. Configure SSH + connection details
python3 scripts/migrate/mm-setup.py

# 4. Refresh local from production
ddev start && pnpm mm -- pull
```

`npx` copies the scripts to `scripts/migrate/` and exits — no dependency is added to `package.json`. Update anytime with `pnpm mm update` (or re-run the `npx` command).

See [Getting Started](_README/getting-started.md) for the full walkthrough, registry setup, and CI configuration.

## 🎛️ Core commands

```bash
pnpm mm                   # command reference
pnpm mm -- pull           # refresh local DB from production
pnpm mm -- pull:all       # DB + assets from production
pnpm mm -- push:dev       # push local DB to the dev server
pnpm mm -- rollback       # undo a pull/push from an auto-snapshot
pnpm mm -- doctor         # pre-flight diagnostics
pnpm mm update            # update MM to the latest version (also: pnpm mm:update)
```

Full reference and every flag: [Commands](_README/commands.md).

## 🛡️ Safety model

- **No production pushes** — all pushes go to dev only.
- **Snapshot before every import** — pre-pull/pre-push snapshots in `storage/backups/` (up to 5 per type); recover with `pnpm mm -- rollback`.
- **Dry-run + confirm** — DB and asset syncs show a size estimate and require confirmation before transferring.
- **Honest exit codes** — `pull`/`push` exit `0` only when everything requested completed, `2` when cancelled or refused by a safety gate, `1` on error. See [Exit codes](_README/commands.md#exit-codes).

More on the rationale: [Why Mighty Migration](_README/why.md).

## 🧳 Existing projects (migrating off git+ssh)

```bash
pnpm remove mighty-migration
npx @mightycitizen/mighty-migration@latest
```

Ensure an `.npmrc` in the project root:

```ini
@mightycitizen:registry=https://npm.pkg.github.com
```

`npx` overwrites the Python files with the latest versions; the setup wizard adds the `mm` script to `package.json`. Your `.cfg` files are never touched — they live only on disk and are gitignored.

---

🦾 _Created and maintained by [Mighty Citizen](https://www.mightycitizen.com) with the help of an AI robot buddy_
