# Homogenize the four Ibexa bundles against a per-dimension canonical standard

The four `vardumper/*Bundle` repos (IbexaAutomaticMigrations, IbexaFormBuilder, IbexaPageBuilder, IbexaThemeTranslations) share ECS/cghooks/Pest conventions but diverge on PHP/Ibexa floors, CI, test coverage, licenses, and directory layout. We will homogenize them in two phases — Phase 1 mechanical (composer, hooks, CI, style configs, LICENSE, templates) for all four, then Phase 2 (PageBuilder test debt, README/docs) — against a canonical standard defined per dimension (majority wins, documented exceptions), not by copying one bundle as a template and not via a new shared template repo yet.

**Status**: accepted (2026-12-27)

## Decisions

- **Generated artifacts stay tracked** (`sbom.json`, `coverage.svg`, `clover.xml`, `cghooks.lock`); only the `apiKey` is removed from README DTrack badge URLs, as it is no longer needed.
- **LICENSE files everywhere**: MIT with correct holder for AutomaticMigrations, FormBuilder, PageBuilder (fixing PageBuilder's wrong DOM-ORM copyright); proprietary notice for ThemeTranslations.
- **Symfony standard layout**: `src/Resources/config/` (and `src/Resources/views/` for templates) in all four — FormBuilder and ThemeTranslations move from top-level `config/`/`templates/`, PageBuilder from top-level `Resources/`.
- **Shared furniture everywhere**: PR/issue templates, CODEOWNERS, Keep-a-Changelog `CHANGELOG.md`, filled `AGENTS.md`. GLOSSARY/ADR only where domain design work happens (AutomaticMigrations first).

## Consequences

- Directory moves require updating flex recipes, extension `load()` paths, and any tests referencing `config/` or `templates/` — they are part of Phase 1, not deferred.
- Per-major trees (Ibexa 5.0 / 6.0 only — 4.x dropped in all bundles, B2) are decided separately; H3's single-range floor recommendation was deferred/superseded by that discussion.
