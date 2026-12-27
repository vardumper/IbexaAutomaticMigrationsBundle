<?php

declare(strict_types=1);

use vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService;
use vardumper\IbexaAutomaticMigrationsBundle\Twig\RecordingStateExtension;

describe('RecordingStateExtension', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $this->settingsService = new SettingsService($this->tmpDir, true, []);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    it('exposes automatic_migrations_is_recording reflecting the settings', function () {
        $extension = new RecordingStateExtension($this->settingsService);
        $functions = $extension->getFunctions();

        expect($functions)->toHaveCount(1)
            ->and($functions[0]->getName())->toBe('automatic_migrations_is_recording');

        $callable = $functions[0]->getCallable();
        expect($callable())->toBeFalse();

        $this->settingsService->setRecording(true);
        expect($callable())->toBeTrue();
    });
});
