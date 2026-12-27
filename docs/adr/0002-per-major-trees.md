# One long-lived branch per Ibexa major, newest green major as `main`

A single `main` with widened ranges (`^4.4|^5.0|^6.0`) let incompatible combinations ship unnoticed — e.g. Pest ≥4.4 (PHPUnit 12 only) claimed alongside Ibexa 4.4 / Symfony 5.4, with every lock resolving to the Ibexa-5 tree only. Each bundle therefore gets long-lived branches `ibexa-5` and `ibexa-6`, each with its own `composer.lock` and CI matrix (Ibexa major × PHP), worked on via local worktrees. `main` is the newest *green* major — currently `ibexa-6` where its CI passes, since Cohesivo 6.0 was released 2026-12-17.

**Status**: accepted (2026-12-27)

## Per-tree stacks

| Tree | Ibexa | Symfony | PHP | Test stack |
|---|---|---|---|---|
| `ibexa-5` | `^5.0` | `^7.4` | `>=8.3` | Pest `>=4.4` / PHPUnit 12, pinned 12.0 schema |
| `ibexa-6` | `^6.0` | `^8.1` | `>=8.5` | Pest `>=4.4` / PHPUnit 12 |

## Decisions

- **Ibexa 4.x support is dropped in all four bundles** (B2, 2026-12-27): too much overhead for an old major. No `ibexa-4` tree, no Pest 2 / PHPUnit 10 stack, **no Symfony 5.4.x ranges anywhere**. FormBuilder's `2.0-dev` drop of Symfony 5.x stands as the precedent, not an exception.
- **PHP floors mirror Ibexa's own minima**: `ibexa-5` → `php: >=8.3` (Ibexa 5.0's floor; 8.4/8.5 also supported, CI matrix 8.3/8.4/8.5, `config.platform.php: 8.3.0`), `ibexa-6` → `php: >=8.5` (CI 8.5, platform 8.5.0). PageBuilder (`>=8.1`) and ThemeTranslations (`^8.2`) are raised to `>=8.3`; the floor is *not* raised to 8.4, which would exclude Ibexa-5-supported 8.3 installs.
- All four bundles get `ibexa-5` and `ibexa-6` trees, with `main` = 6.0 for all four once green (H14/H15, amended 2026-12-27 — originally A/T only).
- Homogenization Phase 1 is applied to the 5.0 tree first, then ported to the 6.0 tree with a scripted diff and a written per-tree delta list (PHP floor, Ibexa/Symfony ranges). No template generator yet.
- Tests are reviewed per tree, not blindly ported — a test passing on both trees is evidence, not an assumption.

## Consequences

- The current `main` (Ibexa-5 lock) becomes the `ibexa-5` branch; `main` is re-pointed at the 6.0 tree per bundle only when that bundle's 6.0 CI is green (H15) — creating the 6.0 branch does not by itself move `main`.
- CI must actually install each major — a PHP-only matrix no longer counts as testing 5.0 or 6.0 support.
- PageBuilder's `pest ^2.0|^4.0` dual-stack handling is removed; Pest `>=4.4` everywhere.
