<?php

declare(strict_types=1);

/*
 * Minimal stand-ins for ibexa/migrations classes, used only when the real
 * package is not installed (local dev). When ibexa/migrations is present,
 * these are skipped and controller tests that need the real constructor
 * signatures skip themselves.
 */

if (!class_exists('Ibexa\Migration\Migration')) {
    eval(<<<'PHP'
namespace Ibexa\Migration;

class Migration
{
    public function __construct(private readonly string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }
}
PHP);
}

if (!class_exists('Ibexa\Migration\Metadata\ExecutionResult')) {
    eval(<<<'PHP'
namespace Ibexa\Migration\Metadata;

class ExecutionResult
{
    private ?\DateTimeImmutable $executedAt = null;

    public function __construct(private readonly string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setExecutedAt(\DateTimeImmutable $executedAt): void
    {
        $this->executedAt = $executedAt;
    }

    public function getExecutedAt(): ?\DateTimeImmutable
    {
        return $this->executedAt;
    }
}
PHP);
}

if (!class_exists('Ibexa\Migration\MigrationService')) {
    define('IBEXA_MIGRATION_STUBS_LOADED', true);
    eval(<<<'PHP'
namespace Ibexa\Migration;

class MigrationService
{
    /** @var array<string, Migration> */
    public array $migrations = [];

    /** @var string[] */
    public array $executedNames = [];

    /** @var string[] */
    public array $executedCalls = [];

    public function addMigration(string $name, bool $executed = false): void
    {
        $this->migrations[$name] = new Migration($name);
        if ($executed) {
            $this->executedNames[] = $name;
        }
    }

    /** @return Migration[] */
    public function listMigrations(): array
    {
        return array_values($this->migrations);
    }

    public function findOneByName(string $name): ?Migration
    {
        return $this->migrations[$name] ?? null;
    }

    public function isMigrationExecuted(Migration $migration): bool
    {
        return in_array($migration->getName(), $this->executedNames, true);
    }

    public function executeOne(Migration $migration): void
    {
        $this->executedCalls[] = $migration->getName();
    }
}
PHP);
}

if (!interface_exists('Ibexa\Contracts\Migration\Metadata\Storage\MetadataStorage')) {
    eval(<<<'PHP'
namespace Ibexa\Contracts\Migration\Metadata\Storage;

use Ibexa\Migration\Metadata\ExecutionResult;

interface MetadataStorage
{
    public function complete(ExecutionResult $result): void;

    public function reset(): void;

    public function getExecutedMigrations(): mixed;
}
PHP);
}

if (!class_exists('Ibexa\Migration\Metadata\Storage\InMemoryMetadataStorage')) {
    eval(<<<'PHP'
namespace Ibexa\Migration\Metadata\Storage;

use Ibexa\Contracts\Migration\Metadata\Storage\MetadataStorage;
use Ibexa\Migration\Metadata\ExecutionResult;

class InMemoryMetadataStorage implements MetadataStorage
{
    /** @var ExecutionResult[] */
    public array $completed = [];

    public bool $resetCalled = false;

    public function complete(ExecutionResult $result): void
    {
        $this->completed[] = $result;
    }

    public function reset(): void
    {
        $this->resetCalled = true;
    }

    public function getExecutedMigrations(): mixed
    {
        return null;
    }
}
PHP);
}
