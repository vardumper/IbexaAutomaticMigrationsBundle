# Plan — AutomaticMigrations redesign + four-bundle homogenization

Design decisions are settled (see [GLOSSARY.md](GLOSSARY.md) and [docs/adr/](docs/adr/)).
This file is the execution checklist. Check items off as they land; do not reorder phases
without revisiting the ADR they depend on.

## Ground rules

- [ ] Ibexa 4.x and Symfony 5.4.x are dropped everywhere. Trees: `ibexa-5` (PHP `>=8.3`, Symfony 7.4, Pest `>=4.4`/PHPUnit 12) and `ibexa-6` (PHP `>=8.5`, Symfony 8.1, Pest `>=4.4`/PHPUnit 12). `main` = newest green tree.
- [ ] Private Ibexa repo credentials only in `~/.composer/auth.json` / CI secrets — never in repo, docs, or logs.
- [ ] No generated migration file is ever overwritten unless it is in the local recording manifest and its on-disk hash still matches.
- [ ] Work on `ibexa-5` first, port to `ibexa-6` with a written per-tree delta list.

## Phase 0 — Branch hygiene (done / pending push)

- [x] AutomaticMigrations `main` fast-forwarded to `0.2.0-dev` (`aa590ec`) — push pending.
- [x] PageBuilder `main` fast-forwarded to `develop` (`c35e2af`) — push pending.
- [x] FormBuilder local branches `ibexa-5` / `ibexa-6` (from `2.0-dev`) created — push/rename pending.
- [ ] ThemeTranslations `feature/code-review` is merged; delete the remote branch when convenient.
- [ ] Commit `GLOSSARY.md`, `docs/adr/`, `PLAN.md` in AutomaticMigrations.

## Phase 1 — Homogenization (all four bundles, `ibexa-5` first)

- [ ] Canonical composer: PHP `>=8.3`, Ibexa `^5.0`, Pest `>=4.4`, `config.platform.php: 8.3.0`, `allow-plugins` incl. cghooks, autoload-dev `…\Tests\`, `test` script.
- [ ] Symfony layout: `src/Resources/config/` + `src/Resources/views/` everywhere (move FormBuilder/ThemeTranslations `config/`+`templates/`, PageBuilder `Resources/`).
- [ ] Style/analysis: ECS PSR-12, PHPStan level 5 on `%cwd%`, PHPMD `ruleset.xml`, blocking Pest in pre-commit, direct `phpmd` (no DDEV), fix malformed `.gitignore`s.
- [ ] LICENSE files everywhere (MIT correct holder; ThemeTranslations proprietary notice).
- [ ] CI: `ci.yml` (tests `--min=50`, ECS, PHPStan; matrix PHP 8.3/8.4/8.5 × Ibexa 5.0) + `code-coverage.yml` + `dtrack-trivy.yml`; remove `apiKey` from README DTrack badge URLs; add `actions/cache`.
- [ ] Shared furniture: PR/issue templates, CODEOWNERS, Keep-a-Changelog `CHANGELOG.md`, filled `AGENTS.md`.
- [ ] Port Phase 1 to `ibexa-6` trees (PHP `>=8.5`, Symfony 8.1, platform 8.5.0); promote `main` per bundle when 6.0 CI is green.

## Phase 2 — AutomaticMigrations recording model

- [ ] Record/Stop button (top right, all admin pages): global, default OFF, shared `var/` settings, `APP_ENV === 'dev'` backstop. Fix `ContentTypeListener` to actually check `SettingsService`.
- [ ] Recording manifest (`var/`) + hash check on resume; coalesce one file per object identity while recording; pulled files never overwritten.
- [ ] Generated files auto-marked executed locally, shown as **Recorded** vs **Applied** in the list.
- [ ] Fix backend actions: Execute (runner, exit-code checked), Mark Executed, Mark Pending (single row only), Delete (file only, refuse executed) — CSRF + permission checks, no `shell_exec`, no metadata reset.
- [ ] Mode detection probes `ibexa/migrations` > fork > mrk-te via `class_exists`.
- [ ] Tests: controller + runner tests, manifest/coalescing tests, Record/Stop gating tests. Then PageBuilder test debt (3 → parity).

## Phase 3 — Ibexa 6 / OSS fork

- [ ] Fork `mrk-te/ibexa-migration-bundle2` → `vardumper/ibexa-migration-bundle` (new namespace), port-only to PHP 8.5 / DBAL 4 / Symfony 8.1.
- [ ] Prove fork on a real Ibexa 6.0 OSS install (Docker Compose, private-repo auth via `~/.composer/auth.json`).
- [ ] AutomaticMigrations 6.0 tree uses the fork for OSS; kaliop detection kept only on `ibexa-5`.

## Phase 4 — Isolated integration testing

- [ ] Docker Compose installs per major (5.0, 6.0) with private-repo auth; scripted smoke test: install bundle → edit a content type in admin → assert one coalesced file → apply it → assert no duplicate-`create` errors after a simulated pull.
- [ ] CI runs the smoke test on the `ibexa-6` tree once the fork exists.
