# Agent notes

## Branches

- `ibexa-5` — Ibexa 5 line (PHP >= 8.3, Symfony 7.4, Pest >= 4.4).
- `ibexa-6` — Ibexa 6 line (PHP >= 8.5, Symfony 8.1, DBAL 4).
- `main` — newest green tree; fast-forward it to `ibexa-6` after each release.

## Releasing

- Stable tags are **immutable on Packagist**: once crawled, a tag's source
  reference is locked. Never move, rewrite, or force-push a published tag —
  Packagist blocks the re-tag, audits it, and emails the maintainer.
- Fix a released version by tagging a **new** version (patch bump, e.g.
  `0.2.1` / `1.0.1`), never by re-tagging.
- Date the CHANGELOG entry and drop the `Unreleased` marker before tagging.
- GitHub Releases are separate from tags: create one per tag (older-major
  line as pre-release, newest line as latest).
- `composer install` sets `core.hooksPath` via the `git-hooks-init` script;
  the pre-commit hook runs `pest --coverage` and fails without xdebug/pcov,
  so use `--no-verify` for commits in environments without a coverage driver.
