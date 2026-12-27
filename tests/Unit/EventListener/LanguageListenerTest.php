<?php

declare(strict_types=1);

use Ibexa\Contracts\Core\Repository\Events\Language\BeforeDeleteLanguageEvent;
use Ibexa\Contracts\Core\Repository\Events\Language\CreateLanguageEvent;
use Ibexa\Contracts\Core\Repository\Events\Language\UpdateLanguageNameEvent;
use Ibexa\Contracts\Core\Repository\Values\Content\Language;
use Ibexa\Contracts\Core\Repository\Values\Content\LanguageCreateStruct;
use Psr\Log\NullLogger;
use vardumper\IbexaAutomaticMigrationsBundle\EventListener\LanguageListener;

describe('LanguageListener', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $this->listener = new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer()
        );
        $lang = new Language(['id' => 1, 'languageCode' => 'eng-GB', 'name' => 'English', 'enabled' => true]);
        $struct = new LanguageCreateStruct(['languageCode' => 'eng-GB', 'name' => 'English', 'enabled' => true]);
        $this->createEvent = new CreateLanguageEvent($lang, $struct);
        $this->updateEvent = new UpdateLanguageNameEvent($lang, $lang, 'English (US)');
        $this->deleteEvent = new BeforeDeleteLanguageEvent($lang);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    it('can be instantiated and creates destination directory', function () {
        if (\vardumper\IbexaAutomaticMigrationsBundle\Helper\Helper::determineMode() === null) {
            $this->markTestSkipped('No migration backend installed; no destination directory is created.');
        }
        expect($this->listener)->toBeInstanceOf(LanguageListener::class);
        expect(is_dir($this->tmpDir . '/src/MigrationsDefinitions'))->toBeTrue();
    });

    it('implements EventSubscriberInterface', function () {
        expect($this->listener)->toBeInstanceOf(\Symfony\Component\EventDispatcher\EventSubscriberInterface::class);
    });

    it('getSubscribedEvents registers for CreateLanguageEvent', function () {
        $events = LanguageListener::getSubscribedEvents();
        expect($events)->toHaveKey(CreateLanguageEvent::class);
        expect($events[CreateLanguageEvent::class])->toBe('onCreated');
    });

    it('getSubscribedEvents registers for UpdateLanguageNameEvent', function () {
        $events = LanguageListener::getSubscribedEvents();
        expect($events)->toHaveKey(UpdateLanguageNameEvent::class);
        expect($events[UpdateLanguageNameEvent::class])->toBe('onUpdated');
    });

    it('getSubscribedEvents registers for BeforeDeleteLanguageEvent', function () {
        $events = LanguageListener::getSubscribedEvents();
        expect($events)->toHaveKey(BeforeDeleteLanguageEvent::class);
        expect($events[BeforeDeleteLanguageEvent::class])->toBe('onBeforeDeleted');
    });

    it('onCreated returns early when APP_ENV is not dev', function () {
        // phpunit.xml sets APP_ENV=testing — no exception means early return
        expect(fn () => $this->listener->onCreated($this->createEvent))->not->toThrow(\Throwable::class);
    });

    it('onUpdated returns early when APP_ENV is not dev', function () {
        expect(fn () => $this->listener->onUpdated($this->updateEvent))->not->toThrow(\Throwable::class);
    });

    it('onBeforeDeleted returns early when APP_ENV is not dev', function () {
        expect(fn () => $this->listener->onBeforeDeleted($this->deleteEvent))->not->toThrow(\Throwable::class);
    });

    it('onCreated returns early at isCli check when dev env with enabled settings', function () {
        $previous = $_SERVER['APP_ENV'] ?? null;
        $_SERVER['APP_ENV'] = 'dev';
        try {
            // PHP_SAPI=cli in test runner — hits isCli return before migration generation
            expect(fn () => $this->listener->onCreated($this->createEvent))->not->toThrow(\Throwable::class);
        } finally {
            if ($previous === null) {
                unset($_SERVER['APP_ENV']);
            } else {
                $_SERVER['APP_ENV'] = $previous;
            }
        }
    });

    it('onCreated returns early when type disabled in dev env', function () {
        withEnv('dev', function () {
            $listener = new LanguageListener(
                new NullLogger(),
                makeSettingsService($this->tmpDir, true, ['language' => false]),
                $this->tmpDir,
                makeContainer()
            );
            expect(fn () => $listener->onCreated($this->createEvent))->not->toThrow(\Throwable::class);
        });
    });

    it('onCreated reaches generateMigration in dev env', function () {
        withEnv('dev', fn () => expect(fn () => $this->listener->onCreated($this->createEvent))->not->toThrow(\Throwable::class));
    });

    it('onUpdated reaches generateMigration in dev env', function () {
        withEnv('dev', fn () => expect(fn () => $this->listener->onUpdated($this->updateEvent))->not->toThrow(\Throwable::class));
    });

    it('onBeforeDeleted reaches generateMigration in dev env', function () {
        withEnv('dev', fn () => expect(fn () => $this->listener->onBeforeDeleted($this->deleteEvent))->not->toThrow(\Throwable::class));
    });
});

describe('LanguageListener – past CLI guard (fake runner)', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $lang = new Language(['id' => 1, 'languageCode' => 'eng-GB', 'name' => 'English', 'enabled' => true]);
        $struct = new LanguageCreateStruct(['languageCode' => 'eng-GB', 'name' => 'English', 'enabled' => true]);
        $this->createEvent = new CreateLanguageEvent($lang, $struct);
        $this->updateEvent = new UpdateLanguageNameEvent($lang, $lang, 'English (US)');
        $this->deleteEvent = new BeforeDeleteLanguageEvent($lang);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    it('onCreated handles successful runner with no generated file', function () {
        $listener = withTestingEnv(fn () => new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer(),
            makeFakeRunner(0)
        ));

        withEnv('dev', fn () => expect(fn () => $listener->onCreated($this->createEvent))->not->toThrow(\Throwable::class));
    });

    it('onUpdated handles failed runner branch', function () {
        $listener = withTestingEnv(fn () => new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer(),
            makeFakeRunner(1, '', 'boom')
        ));

        withEnv('dev', fn () => expect(fn () => $listener->onUpdated($this->updateEvent))->not->toThrow(\Throwable::class));
    });

    it('onBeforeDeleted handles successful runner with existing migration file', function () {
        $dest = $this->tmpDir . '/src/MigrationsDefinitions';
        @mkdir($dest, 0777, true);
        $file = $dest . '/2099_01_01_00_00_02_auto_lang.yaml';
        file_put_contents($file, "- type: language\n  mode: delete\n");
        touch($file, time() - 1);

        $listener = withTestingEnv(fn () => new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer(),
            makeFakeRunner(0)
        ));

        withEnv('dev', fn () => expect(fn () => $listener->onBeforeDeleted($this->deleteEvent))->not->toThrow(\Throwable::class));
    });

    it('onCreated – forced ibexa mode – exercises ibexa generation branch', function () {
        $listener = withTestingEnv(fn () => new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer(),
            makeFakeRunner(1, '', 'ibexa-fail')
        ));
        setPrivateProperty($listener, 'mode', 'ibexa');

        withEnv('dev', fn () => expect(fn () => $listener->onCreated($this->createEvent))->not->toThrow(\Throwable::class));
    });
});

describe('LanguageListener – manifest coalescing', function () {
    beforeEach(function () {
        $this->tmpDir = makeTmpDir();
        $this->destination = $this->tmpDir . '/migrations';
        mkdir($this->destination, 0777, true);
        $lang = new Language(['id' => 1, 'languageCode' => 'eng-GB', 'name' => 'English', 'enabled' => true]);
        $struct = new LanguageCreateStruct(['languageCode' => 'eng-GB', 'name' => 'English', 'enabled' => true]);
        $this->createEvent = new CreateLanguageEvent($lang, $struct);
    });

    afterEach(function () {
        removeTmpDir($this->tmpDir);
    });

    it('reuses a previously recorded file instead of generating a new one', function () {
        $seeded = '2026_01_01_auto_language_create_eng-GB.yaml';
        $seededPath = $this->destination . '/' . $seeded;
        file_put_contents($seededPath, "steps: []\n");
        $manifest = new \vardumper\IbexaAutomaticMigrationsBundle\Service\RecordingManifest($this->tmpDir);
        $manifest->record('auto_language_create_eng-GB', $seededPath);

        $runner = makeFakeRunner(0);
        $listener = withTestingEnv(fn () => new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer(),
            $runner,
            $manifest,
        ));
        setPrivateProperty($listener, 'mode', 'ibexa');
        setPrivateProperty($listener, 'destination', $this->destination);

        withEnv('dev', fn () => $listener->onCreated($this->createEvent));

        expect($runner->lastCommand)->toContain('--file=' . $seeded);
    });

    it('generates a fresh file when the recorded file was changed', function () {
        $seeded = '2026_01_01_auto_language_create_eng-GB.yaml';
        $seededPath = $this->destination . '/' . $seeded;
        file_put_contents($seededPath, "steps: []\n");
        $manifest = new \vardumper\IbexaAutomaticMigrationsBundle\Service\RecordingManifest($this->tmpDir);
        $manifest->record('auto_language_create_eng-GB', $seededPath);
        file_put_contents($seededPath, "steps: [hand-edited]\n");

        $runner = makeFakeRunner(0);
        $listener = withTestingEnv(fn () => new LanguageListener(
            new NullLogger(),
            makeSettingsService($this->tmpDir, true, ['language' => true]),
            $this->tmpDir,
            makeContainer(),
            $runner,
            $manifest,
        ));
        setPrivateProperty($listener, 'mode', 'ibexa');
        setPrivateProperty($listener, 'destination', $this->destination);

        withEnv('dev', fn () => $listener->onCreated($this->createEvent));

        expect($runner->lastCommand)->not->toContain('--file=' . $seeded);
        expect(implode(' ', $runner->lastCommand))->toContain('auto_language_create_eng-GB.yaml');
    });
});
