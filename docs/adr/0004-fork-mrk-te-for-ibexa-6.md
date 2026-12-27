# Fork mrk-te/ibexa-migration-bundle2 for Ibexa 6; drop kaliop on 6.0

`ibexa/migrations` is not installable in the Ibexa OSS edition, and the official Kaliop→Ibexa YAML converter is therefore useless for OSS users — so the OSS migration backend must be maintained. mrk-te/ibexa-migration-bundle2 has no Ibexa 6.0 release (PHP `^8.3`, DBAL `^2.11|^3.0` vs 6.0's PHP ≥8.5, DBAL 4, Symfony 8.1), and kaliop is legacy eZPlatform-era code. We will fork mrk-te only, as `vardumper/ibexa-migration-bundle` with a new namespace, port-only scope first (make it run on Ibexa 6.0), and drop kaliop from the 6.0 tree (detection kept only on 4.4/5.0).

**Status**: accepted (2026-12-27)

## Decisions

- Mode detection probes all three backends via `class_exists` on their `GenerateCommand` classes, priority: `ibexa/migrations` > fork > mrk-te. No composer `installed.json` parsing.
- The fork's scope stops at "runs on Ibexa 6" until proven on a real 6.0 install; absorbing YAML fixups (`fixKaliopMigrationYaml` etc.) is a later phase.

## Consequences

- The fork becomes a fifth maintained repo; its CI must exercise Ibexa 6.0 (and 5.0, if it keeps 5.0 support).
- AutomaticMigrations' 6.0 tree depends on the fork for OSS installs, not on mrk-te.
