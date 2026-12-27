# IbexaAutomaticMigrationsBundle

Automatically records Ibexa admin changes as migration files, so schema and settings changes can be propagated to other environments instead of being lost in one database.

## Language

**Recording**:
The state in which admin changes generate migration files. Recording is off by default; turning it on starts a recording session, turning it off stops generation without discarding the session's record.
_Avoid_: Enabled, active, mode

**Recorded migration**:
A migration file generated from an admin event. The local database already reflects the change, so the file is marked executed locally; it has not necessarily been applied anywhere else.
_Avoid_: Pending, unapplied

**Applied migration**:
A migration file deliberately run through the migration backend's migrate command. Only human or CLI runs count as applied; generation alone never applies a file.
_Avoid_: Executed (use only when speaking of the backend's own metadata), recorded

**Recording manifest**:
The local record of which migration files this install generated during recording. Only manifest entries may be overwritten by coalescing; files from other developers are never touched.
_Avoid_: Registry, index, cache

**Coalescing**:
Replacing the previously recorded file for the same object with a newly generated one, instead of accumulating one file per edit. Only manifest entries, only while recording, and only when the file on disk still matches what was recorded.
_Avoid_: Merging, diffing, deduplication

**Object identity**:
The stable identifier of a migratable thing (e.g. a content type's identifier) that determines which file a change belongs to.
_Avoid_: ID, name, handle

**Migration backend**:
The installed bundle that owns migration generation and execution — `ibexa/migrations` (commercial editions), `mrk-te/ibexa-migration-bundle2` or its fork `vardumper/ibexa-migration-bundle` (OSS), or legacy kaliop.
_Avoid_: Mode, driver, engine

**Per-major tree**:
A long-lived branch dedicated to one Ibexa major version (5.0 or 6.0; 4.x is dropped), with its own dependency ranges and CI. `main` is the newest major whose tree is green.
_Avoid_: Version branch, release branch
