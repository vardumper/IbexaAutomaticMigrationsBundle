# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.6] - 2026-12-29

### Fixed

- CI: drop the `ibexa/migrations:^4.6` matrix variant — the package is
  gated on a private registry (not on Packagist), so GitHub Actions
  could not resolve it. The `none` variant still exercises the
  backend-less no-op path and the `vardumper` fork covers Kaliop
  generation.
- CI: generate `coverage-report/` (`--coverage-html`) so the coverage
  artifact upload no longer warns about a missing path.
- CI: run the Code Style / Static Analysis jobs on PHP 8.5 instead of
  the hardcoded 8.3, which fatals against the `>= 8.5` platform check.

### Removed

- README: drop the `Ibexa DXP >= v4.4 (untested)` requirement — Ibexa
  4.x support was dropped in favour of the `ibexa-5` / `ibexa-6` trees.

## [1.0.5] - 2026-12-29

## [0.2.5] - 2026-12-29
>>>>>>> 4a93c04 (docs: add 0.2.6 entry to CHANGELOG)

### Changed

- CI / DTrack modernisation: Dependency Track now uses per-tree child
  projects (`ibexa-automatic-migrations-bundle-ibexa-5` /
  `ibexa-automatic-migrations-bundle-ibexa-6`, version `ibexa-5` /
  `ibexa-6`) auto-created under a parent project via the
  `DTRACK_PARENT_UID` secret, instead of one shared project overwritten
  by whichever tree uploaded last.
- Trivy `v0.69.3` → `v0.77.0`, so generated CycloneDX SBOMs use
  specVersion 1.7.
- `actions/cache` `v4` → `v5` (Node.js 24 LTS); dropped `--ansi` from
  the ECS CI check.

### Removed

- Packagist "Latest Stable Version" badge (lagged on the old tree);
  replaced with a GitHub latest-release badge linking to the releases
  page.

## [1.0.4] - 2026-12-28

### Fixed

- Mark applied / mark pending: fix a 500 error in Kaliop mode on
  fresh installs — `kaliop_migrations` is only created lazily by
  the Kaliop CLI, so the bulk actions now create it (mirroring
  `Migration::createTable()`) before updating/inserting rows.

## [1.0.3] - 2026-12-28

### Fixed

- Migrations list: fix a 500 error in Kaliop mode
  (`vardumper/ibexa-migration-bundle`) — `getSortValue()` called
  `getName()` on the plain `stdClass` (`['name' => ...]`) that
  `getKaliopMigrationsWithStatus()` stores for each migration file.
  The name is now normalized via `migrationName()`.

### Changed

- Pre-commit: remove `--ansi`/`--no-ansi` from the `swiss-knife-*`
  composer scripts (and `check-cs`/`fix-cs` and the phpstan call in
  `.githooks/pre-commit`) — `swiss-knife` does not accept those flags,
  so the hook failed on every commit.

## [1.0.2] - 2026-12-28

### Fixed

- Record/Stop button: render a proper filled icon instead of text glyphs,
  and use a visible button style for the recording (Stop) state — the
  previous `ibexa-btn--danger` class is not defined in Ibexa, so the Stop
  button was invisible on the dark top bar.
- Record/Stop button: use the small size (32px) with an out-of-flow icon,
  and pin the idle-state colors so the button no longer disappears on
  hover on the dark top bar.
- Record/Stop button: add a left margin in the dark top bar only, so it
  no longer sits flush against the notifications bell.
- Migrations list: fix a 500 error when running against `ibexa/migrations`
  (Experience installs) — `getSortValue()` read the private `$name`
  property instead of calling `getName()`.

### Changed

- Recognize the renamed `vardumper/ibexa-migration-bundle` fork in the
  activation check and mode detection; require it as `^4.0` in
  `require-dev`.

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
