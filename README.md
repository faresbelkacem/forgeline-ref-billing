# billing (Forgeline reference repository)

Small billing application: invoices, payments and failed payments shown in a customer's invoice history. PHP 8.5, Symfony 7.4, SQLite, Doctrine Migrations. Seed of the GitHub repository `forgeline-ref-billing` (published by `make reference-publish`, E0.S12).

## Stored commands (AC1)

Defined as argument lists in `forgeline.commands.json`:

| Name | Argument list |
| --- | --- |
| setup | `["composer","install"]` |
| test | `["vendor/bin/phpunit"]` |
| lint | `["vendor/bin/php-cs-fixer","check"]` |
| start | `["php","-S","0.0.0.0:8000","-t","public"]` |

`scripts/run-stored-commands.sh` runs them in a clean container (Docker only). `start` needs `php bin/console doctrine:migrations:migrate -n` and `php bin/console app:seed` first. Pages: `/customers/acme/invoices` (history), `/health` (status, environment, release).

## Registering this part (AC2)

- `data_change_paths` of `part_guarded_areas`: **`migrations/**`**
- Sample request: "Customers should not see failed payments in their invoice history." It changes the history template and the repository query. Data changes are additive only (`migrations/Version20261116000001.php` only creates tables; its `down` refuses).
- Environments: `test_site_environment` = `test_site`, `production_environment` = `production`. Runner label: `forgeline-guest`.

## Pipelines (AC3)

| Workflow | Trigger | Does |
| --- | --- | --- |
| `.github/workflows/ci.yml` | pull request to `main` (including `forgeline/*`) | phpunit and php-cs-fixer. `contents: read`, no secrets. |
| `.github/workflows/deploy-test-site.yml` | push to `main` | `docker compose -f compose.test-site.yaml up`, job in environment `test_site` (GitHub records the deployment). Port 127.0.0.1:8210. |
| `.github/workflows/deploy-production.yml` | tag `forgeline-release-*` | Same with `compose.production.yaml`, job in protected environment `production`. Port 127.0.0.1:8211. Page banner says it is a demonstration environment. |

All jobs run on `[self-hosted, forgeline-guest]`. Docker resources use the prefix `forgeline-e0s10`.

## Error monitor (AC4)

`sentry/sentry-symfony`. The DSN is read from `SENTRY_DSN` (empty: SDK off). `environment` comes from `SENTRY_ENVIRONMENT` (`test_site`, `production`) and `release` from `SENTRY_RELEASE`, set in the image from the build argument `COMMIT_SHA` (the commit SHA). `/_boom` throws a deliberate error to prove it. Production DSN and `APP_SECRET` live in the protected `production` environment.

## Section 11.8 checklist

| Need | Status |
| --- | --- |
| Stored commands | done, tested by `scripts/run-stored-commands.sh` |
| Pipeline for `forgeline/*` without secrets, read-only | workflow files written; branch policy of environments, no repository secrets, read-only default token: pending E0.S8/E0.S12 (needs GitHub) |
| Test-site deploy with environment job | workflow written; run on the guest runner: pending E0.S8/E0.S12 |
| Production deploy on tags with protected environment | workflow written; protected environment and run: pending E0.S8/E0.S12 |
| Error monitor with environment and release | done in code and tested (DSN is a placeholder from the environment; real project: pending E0.S12) |
| Branch protection | pending E0.S12 (needs GitHub) |

## Verified locally (without guest or GitHub)

phpunit (6 tests), php-cs-fixer check, stored-commands script in a clean container, both Compose stacks built and answered `/health` with the right environment and release. Not verified, pending E0.S8/E0.S12: self-hosted runner execution, deployment records on GitHub, AC3 end to end, a real Sentry event.

## Local development without PHP

```
docker build --target base -t forgeline-e0s10-billing-base .
docker run --rm -v "$PWD":/app -w /app forgeline-e0s10-billing-base vendor/bin/phpunit
```
