# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-27

### Fixed

- CI: the SBOM workflow no longer force-pushes `sbom.json` updates to the
  triggering branch. It rebases before pushing, runs only on pushes to
  long-lived branches, and succeeds when the SBOM is unchanged.

## [1.0.0] - 2026-12-27

First release targeting **Ibexa 6.0**. Includes everything from the
`ibexa-5` line's 0.2.0 (Record/Stop recording model, manifest coalescing,
global top-bar Record/Stop button, per-migration-only bulk actions with
CSRF/permission enforcement), plus the following port changes:

### Changed

- Requires PHP `>= 8.5` (platform 8.5.0), `ibexa/core` and
  `ibexa/admin-ui` `^6.0` (Symfony 8.1, DBAL 4).
- Listeners no-op when no migration backend resolves a destination instead
  of crashing, so installs without a backend are safe.
- `phpmd` upgraded to `^3.0` (pdepend `^3.1`) for Symfony 8 support;
  phpmd remains a pre-commit-only tool.
- Git hooks are installed via a dependency-free `core.hooksPath` script
  instead of `brainmaestro/composer-git-hooks` (no Symfony 8 release).

### Removed

- `mrk-te/ibexa-migration-bundle2` from `require-dev`: mrk-te has no Ibexa
  6.0 support (PHP `^8.3`, DBAL `^2.11|^3.0`). Kaliop generation on 6.0 is
  provided by the `vardumper/ibexa-migration-bundle` fork once published;
  mode detection already probes for it. Kaliop detection remains on the
  `ibexa-5` branch only.

## [0.1.18] and earlier

See the git history for releases prior to this changelog.
