<?php

declare(strict_types=1);

use vardumper\IbexaAutomaticMigrationsBundle\Service\RecordingManifest;

describe('RecordingManifest', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $this->destination = $this->tmpDir . '/migrations';
        mkdir($this->destination, 0777, true);
        $this->manifest = new RecordingManifest($this->tmpDir);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    it('returns null for unknown keys', function () {
        expect($this->manifest->reusableFile('content_type:foo:create', $this->destination))->toBeNull();
    });

    it('reuses a recorded file whose hash still matches', function () {
        $path = $this->destination . '/2026_01_01_auto_content_type_create_foo.yaml';
        file_put_contents($path, "steps: []\n");

        $this->manifest->record('content_type:foo:create', $path);

        expect($this->manifest->reusableFile('content_type:foo:create', $this->destination))
            ->toBe('2026_01_01_auto_content_type_create_foo.yaml');
    });

    it('refuses to reuse a file whose content changed since recording', function () {
        $path = $this->destination . '/auto.yaml';
        file_put_contents($path, "steps: []\n");
        $this->manifest->record('content_type:foo:create', $path);

        file_put_contents($path, "steps: [changed]\n");

        expect($this->manifest->reusableFile('content_type:foo:create', $this->destination))->toBeNull();
    });

    it('refuses to reuse a missing file', function () {
        $path = $this->destination . '/gone.yaml';
        file_put_contents($path, "steps: []\n");
        $this->manifest->record('content_type:foo:create', $path);
        unlink($path);

        expect($this->manifest->reusableFile('content_type:foo:create', $this->destination))->toBeNull();
    });

    it('persists entries across instances and forgets on demand', function () {
        $path = $this->destination . '/auto.yaml';
        file_put_contents($path, "steps: []\n");
        $this->manifest->record('content_type:foo:create', $path);

        $other = new RecordingManifest($this->tmpDir);
        expect($other->entries())->toHaveKey('content_type:foo:create');

        $other->forget('content_type:foo:create');
        expect($this->manifest->entries())->not->toHaveKey('content_type:foo:create');
    });

    it('ignores recording a missing file', function () {
        $this->manifest->record('content_type:foo:create', $this->destination . '/nope.yaml');
        expect($this->manifest->entries())->toBe([]);
    });
});
