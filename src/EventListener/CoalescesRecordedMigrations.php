<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\EventListener;

use vardumper\IbexaAutomaticMigrationsBundle\Service\RecordingManifest;

/**
 * Manifest-gated coalescing for generated migration files.
 *
 * The manifest key is the generated migration's base name
 * (`auto_<type>_<mode>_<identifier>`), which uniquely identifies an object
 * plus operation. While recording, a repeated event for the same key
 * overwrites the file this install recorded earlier instead of creating a
 * new one; files whose on-disk hash no longer matches the manifest are
 * never touched.
 */
trait CoalescesRecordedMigrations
{
    private RecordingManifest $recordingManifest;

    protected function initRecordingManifest(?RecordingManifest $manifest, string $projectDir): void
    {
        $this->recordingManifest = $manifest ?? new RecordingManifest($projectDir);
    }

    /** Reusable filename for $key, or null when a fresh file must be generated. */
    protected function reusableRecordedFile(string $key): ?string
    {
        return $this->recordingManifest->reusableFile($key, $this->destination);
    }

    protected function hasRecordedEntry(string $key): bool
    {
        return $this->recordingManifest->hasEntry($key);
    }

    protected function recordGeneratedMigration(string $key, string $fullPath): void
    {
        $this->recordingManifest->record($key, $fullPath);
    }
}
