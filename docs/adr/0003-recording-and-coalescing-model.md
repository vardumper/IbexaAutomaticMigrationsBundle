# Recording is a session: coalesce while recording, auto-execute locally, manifest-gated overwrites

Generated migration files are created *after* the admin change already hit the local DB, so they are marked executed immediately in the local metadata table — otherwise a later `migrate` (e.g. after a `git pull` of a colleague's migrations) would re-apply local changes and hit duplicate-`create` errors. Ibexa YAML migrations are name-keyed with no content hash, and Kaliop/mrk-te records `md5` without enforcing it, so overwriting a file that may already be applied elsewhere would silently diverge. Therefore: a global Record/Stop switch (default OFF, shared `var/` settings, `APP_ENV === 'dev'` backstop) gates generation; while recording, repeated edits to the same object overwrite **one** file per object; the list distinguishes **Recorded** (generated, local DB already reflects it) from **Applied** (deliberately run via `migrate`).

**Status**: accepted (2026-12-27)

## Decisions

- Overwriting is manifest-gated: only files this install generated are listed in a local manifest (`var/ibexa_automatic_migrations_recorded.yaml`). Pulled files are never overwritten; a same-object pulled file forces a new file instead.
- Stop does **not** clear the manifest (Q2d, option b): generation is blocked while off, and turning Record back on resumes overwriting the same files. This is a deliberate deviation from the freeze-on-stop alternative, accepted with the risk that a file applied elsewhere could still be overwritten — mitigated by a hash check on resume (see Consequences).
- Generation still delegates to `ibexa:migrations:generate` / `kaliop:migration:generate` / the fork's generator; this bundle decides *when* and *how many* files, not step semantics.
- Backend actions are fixed first (runner-based, CSRF + permission, per-migration only) before any diff/apply redesign.

## Consequences

- On Record-on resume, each manifest entry's stored file hash must be compared with the on-disk file; a mismatch (pulled, hand-edited, or overwritten by another process) means "do not overwrite — generate a new file".
- The manifest is local state, never committed; it lives under `var/` alongside the settings file.
