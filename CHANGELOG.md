# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
