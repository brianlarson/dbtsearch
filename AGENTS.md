## Branches and deploys

Branch off `develop`. Open PRs into `develop` (CI runs there). Merging to `develop` auto-deploys staging at [dev.dbtsearch.org](https://dev.dbtsearch.org). Promote `develop` → `main`; production deploys only via the manual **Deploy Production** workflow. See [docs/deploy-cloudways.md](docs/deploy-cloudways.md) and [docs/STAGING-dev.dbtsearch.org.md](docs/STAGING-dev.dbtsearch.org.md).

## Agent skills

### Issue tracker

Issues live in GitHub Issues for `brianlarson/dbtsearch`. See `docs/agents/issue-tracker.md`.

### Triage labels

Default five-role labels: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: `GLOSSARY.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.
