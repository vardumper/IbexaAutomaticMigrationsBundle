<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(PHPUnit\Framework\TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

expect()->extend('toBeTwo', function () {
    return $this->toBe(2);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the amount of code duplication.
|
*/

function something()
{
    // ..
}

/**
 * Create a minimal ContainerInterface stub for use in EventListener tests.
 */
function makeContainer(): \Symfony\Component\DependencyInjection\ContainerInterface
{
    return new class () implements \Symfony\Component\DependencyInjection\ContainerInterface {
        public function get(string $id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
        {
            return null;
        }
        public function has(string $id): bool
        {
            return false;
        }
        public function initialized(string $id): bool
        {
            return false;
        }
        public function getParameter(string $name): array|bool|string|int|float|null
        {
            return null;
        }
        public function hasParameter(string $name): bool
        {
            return false;
        }
        public function setParameter(string $name, mixed $value): void
        {
        }
        public function set(string $id, ?object $service): void
        {
        }
    };
}

/**
 * Create a ContainerInterface that returns the given service for 'ibexa.api.service.content_type'
 * and null for everything else (e.g. doctrine.dbal.default_connection).
 * This allows onIbexaPublishContentTypeDraft tests to bypass the "null → TypeError" barrier.
 */
function makeContainerWith(object $contentTypeService): \Symfony\Component\DependencyInjection\ContainerInterface
{
    return new class ($contentTypeService) implements \Symfony\Component\DependencyInjection\ContainerInterface {
        public function __construct(private readonly object $cts)
        {
        }

        public function get(string $id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
        {
            if ($id === 'ibexa.api.service.content_type') {
                return $this->cts;
            }
            return null;
        }

        public function has(string $id): bool
        {
            return false;
        }
        public function initialized(string $id): bool
        {
            return false;
        }
        public function getParameter(string $name): array|bool|string|int|float|null
        {
            return null;
        }
        public function hasParameter(string $name): bool
        {
            return false;
        }
        public function setParameter(string $name, mixed $value): void
        {
        }
        public function set(string $id, ?object $service): void
        {
        }
    };
}

/**
 * Create a real SettingsService instance backed by a temp directory.
 */
function makeSettingsService(string $tmpDir, bool $enabled = false, array $types = []): \vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService
{
    $service = new \vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService($tmpDir, $enabled, $types);
    if ($enabled) {
        // isEnabled() now also requires an active recording session.
        $service->setRecording(true);
    }
    return $service;
}

/**
 * Create a temp directory for tests and return its path. Caller is responsible for cleanup.
 */
function makeTmpDir(): string
{
    $dir = sys_get_temp_dir() . '/ibm_test_' . uniqid();
    mkdir($dir, 0777, true);
    return $dir;
}

/**
 * Recursively remove a directory.
 */
function removeTmpDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $iter = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iter as $item) {
        $item->isDir() ? rmdir((string)$item) : unlink((string)$item);
    }
    rmdir($dir);
}

/**
 * Run a callable with APP_ENV temporarily set to the given value.
 * Restores the previous value (or unsets it) in a finally block.
 */
function withEnv(string $env, callable $fn): void
{
    $previous = $_SERVER['APP_ENV'] ?? null;
    $_SERVER['APP_ENV'] = $env;
    try {
        $fn();
    } finally {
        if ($previous === null) {
            unset($_SERVER['APP_ENV']);
        } else {
            $_SERVER['APP_ENV'] = $previous;
        }
    }
}

/**
 * Create a fake MigrationRunnerInterface that captures calls and returns configured values.
 * Pass exitCode=0 to simulate a successful migration generation.
 */
function makeFakeRunner(int $exitCode = 1, string $output = '', string $errorOutput = ''): \vardumper\IbexaAutomaticMigrationsBundle\Process\MigrationRunnerInterface
{
    return new class ($exitCode, $output, $errorOutput) implements \vardumper\IbexaAutomaticMigrationsBundle\Process\MigrationRunnerInterface {
        /** @var array<string> */
        public array $lastCommand = [];
        public string $lastWorkingDir = '';

        public function __construct(
            private readonly int $exitCode,
            private readonly string $out,
            private readonly string $errOut
        ) {
        }

        /** @param array<string> $command */
        public function run(array $command, string $workingDirectory): void
        {
            $this->lastCommand = $command;
            $this->lastWorkingDir = $workingDirectory;
        }

        public function getExitCode(): ?int
        {
            return $this->exitCode;
        }

        public function getOutput(): string
        {
            return $this->out;
        }

        public function getErrorOutput(): string
        {
            return $this->errOut;
        }
    };
}

/**
 * Construct a listener with APP_ENV=testing so isCli is false, allowing event handlers
 * to proceed past the CLI guard when APP_ENV is later set to 'dev'.
 *
 * @param callable $factory  Must return the listener instance; called while APP_ENV=testing
 */
function withTestingEnv(callable $factory): mixed
{
    $previous = $_SERVER['APP_ENV'] ?? null;
    $_SERVER['APP_ENV'] = 'testing';
    try {
        return $factory();
    } finally {
        if ($previous === null) {
            unset($_SERVER['APP_ENV']);
        } else {
            $_SERVER['APP_ENV'] = $previous;
        }
    }
}

/**
 * Set a private/protected property on an object for branch-oriented tests.
 */
function setPrivateProperty(object $target, string $property, mixed $value): void
{
    $ref = new \ReflectionObject($target);
    $prop = $ref->getProperty($property);
    $prop->setAccessible(true);
    $prop->setValue($target, $value);
}

require_once __DIR__ . '/Support/IbexaMigrationStubs.php';
