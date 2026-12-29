# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.10] - 2026-12-29

### Changed

- The README header `<table>` was replaced by a centered `<p>`: GitHub
  strips inline styles from table cells, so the previous `border:none`
  never applied and cells rendered with a 1px outline.

## [1.0.9] - 2026-12-29

### Added

- Cohesivo 6.x and Ibexa 6.x SVG badges (favicon-based, grey style) in
  `src/Resources/badges/`, shown in the README, plus the Cohesivo
  logotype above the badge row.
- The pre-commit hook now regenerates `coverage.svg` from `clover.xml`
  via `bin/generate-coverage-badge.php` and stages both files.

## [1.0.8] - 2026-12-29

### Fixed

- Listeners no longer crash when no migration backend is installed
  (`$destination` is nullable and mkdir is guarded).
- Kaliop bulk actions derive the destination from the resolved mode
  instead of re-detecting installed classes, so `mark_executed` /
  `mark_pending` create the `kaliop_migrations` table in backend-less
  setups.

### CI

- Pick the Ibexa 6 matrix on `pull_request` events via `github.base_ref`
  (previously `github.ref_name` was the PR head branch, so PRs ran the
  Ibexa 5 matrix against the Ibexa 6 lock).
- Only enforce the 50% coverage minimum when a migration backend is
  installed; the backend-less variant structurally falls below it.

## [0.2.7] - 2026-12-29

### Fixed

- Slugify generated migration file names (`Helper::slugifyMigrationName`)
  in all listeners: identifiers with spaces, uppercase or slashes
  (e.g. content type groups, roles) no longer produce invalid filenames.
- Create/update detection for roles no longer globs migration files
  (substring matches misclassified new roles as updates); it now checks
  the migration status table for an executed CREATE, like content types.
- The "Migrations" breadcrumb on the Settings page links to the
  migrations list, and the Migrations menu item is marked current on
  both the list and the Settings page.

## [1.0.6] - 2026-12-29

### Fixed

- CI: drop the `ibexa/migrations:^4.6` matrix variant — the package is
  gated on a private registry (not on Packagist), so GitHub Actions
  could not resolve it. The `none` variant still exercises the
  backend-less no-op path and `mrk-te` covers Kaliop generation.
- CI: generate `coverage-report/` (`--coverage-html`) so the coverage
  artifact upload no longer warns about a missing path.

### Removed

- README: drop the `Ibexa DXP >= v4.4 (untested)` requirement — Ibexa
  4.x support was dropped in favour of the `ibexa-5` / `ibexa-6` trees.

## [0.2.5] - 2026-12-29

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

## [0.2.4] - 2026-12-28

### Security

- Update `twig/twig` `v3.24.0` → `v3.32.1` (fixes
  [GHSA-7p85-w9px-jpjp](https://github.com/advisories/GHSA-7p85-w9px-jpjp) /
  CVE-2026-46633, PHP code injection via a `{% use %}` template name) and
  `mtdowling/jmespath.php` `2.8.0` → `2.11.0` (fixes
  [GHSA-pcw8-m77r-2528](https://github.com/advisories/GHSA-pcw8-m77r-2528) /
  CVE-2026-54133, `CompilerRuntime` code injection). Both are transitive
  (`ibexa/core` / `ibexa/admin-ui` and `mrk-te/ibexa-migration-bundle2`
  respectively); `^2.0.0` already allowed the fixed versions — only the
  lockfile was stale.

## [0.2.3] - 2026-12-28

### Fixed

- Migrations list: fix a 500 error in Kaliop mode
  (`vardumper/ibexa-migration-bundle`) — `getSortValue()` called
  `getName()` on the plain `stdClass` (`['name' => ...]`) that
  `getKaliopMigrationsWithStatus()` stores for each migration file.
  The name is now normalized via `migrationName()`.
- Mark applied / mark pending: fix a 500 error in Kaliop mode on
  fresh installs — `kaliop_migrations` is only created lazily by
  the Kaliop CLI, so the bulk actions now create it (mirroring
  `Migration::createTable()`) before updating/inserting rows.

## [0.2.2] - 2026-12-28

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
  activation check and mode detection.

## [0.2.1] - 2026-12-27

### Fixed

- CI: the SBOM workflow no longer force-pushes `sbom.json` updates to the
  triggering branch. It rebases before pushing, runs only on pushes to
  long-lived branches, and succeeds when the SBOM is unchanged.

## [0.2.0] - 2026-12-27

### Added

- Record/Stop recording model: a global Record/Stop toggle (default **off**),
  persisted in `var/ibexa_automatic_migrations_settings.yaml`. All listeners
  only generate migrations while recording is active. The `APP_ENV === 'dev'`
  backstop is retained.
- Recording manifest (`var/ibexa_automatic_migrations_manifest.yaml`): while
  recording, repeated changes to the same object coalesce into a single
  migration file. Overwrites are manifest-gated — only files this install
  generated are ever overwritten; pulled files are never touched. Stopping
  recording keeps the manifest, so resuming overwrites the same files.
- Global top-bar Record/Stop button, rendered in the admin UI header via the
  `admin-ui-header-user-menu-middle` component group (top-right, between the
  notifications bell and the user avatar), with the context-menu buttons on
  the migrations pages kept as fallback.
- `POST /migrations/recording` endpoint to toggle recording.
- Controller tests covering the recording toggle and all bulk actions
  (CSRF rejection, permission denial, per-migration-only behavior).

### Changed

- The migrations list distinguishes **Recorded** (generated while recording)
  from **Applied** (executed via a deliberate `migrate` run).
- `mark_pending` now deletes only that migration's metadata row instead of
  resetting and re-executing every migration.
- `delete` refuses applied migrations and deletes only the selected
  migration's file and metadata row.
- Kaliop `execute` now runs through `MigrationRunnerInterface` instead of
  `shell_exec`.
- All POST actions require a valid CSRF token and `setup/system_info`
  permission.
- The `user_group` setting toggle is now persisted.

### Fixed

- `ContentTypeListener` now gates on `SettingsService` like every other
  listener.
- `SectionListener` post-generation was a stub; it now resolves the generated
  file and records it in the manifest.

### Removed

- `brainmaestro/composer-git-hooks`: replaced by a dependency-free
  `post-install`/`post-update` script setting `core.hooksPath` to `.githooks`.

## [0.1.18] and earlier

See the git history for releases prior to this changelog.
