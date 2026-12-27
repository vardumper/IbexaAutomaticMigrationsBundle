<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\EventListener;

use Ibexa\Contracts\Core\Repository\Events\Role\BeforeDeleteRoleEvent;
use Ibexa\Contracts\Core\Repository\Events\Role\CreateRoleEvent;
use Ibexa\Contracts\Core\Repository\Events\Role\PublishRoleDraftEvent;
use Ibexa\Contracts\Core\Repository\Events\Role\UpdateRoleDraftEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use vardumper\IbexaAutomaticMigrationsBundle\Helper\Helper;
use vardumper\IbexaAutomaticMigrationsBundle\Process\MigrationRunnerInterface;
use vardumper\IbexaAutomaticMigrationsBundle\Process\SymfonyProcessRunner;
use vardumper\IbexaAutomaticMigrationsBundle\Service\RecordingManifest;
use vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService;

final class RoleListener implements EventSubscriberInterface
{
    use CoalescesRecordedMigrations;
    private bool $isCli = false;
    private ?string $mode = null;
    private string $projectDir;
    private ?string $destination;
    private ContainerInterface $container;
    private array $consoleCommand;
    private MigrationRunnerInterface $migrationRunner;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly SettingsService $settingsService,
        string $projectDir,
        ContainerInterface $container,
        ?MigrationRunnerInterface $migrationRunner = null,
        ?RecordingManifest $recordingManifest = null
    ) {
        $this->container = $container;
        $this->migrationRunner = $migrationRunner ?? new SymfonyProcessRunner();
        $this->projectDir = rtrim($projectDir, DIRECTORY_SEPARATOR);
        $this->initRecordingManifest($recordingManifest, $this->projectDir);
        $this->isCli = PHP_SAPI === 'cli' && ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null) !== 'testing';
        $this->consoleCommand = ['php', '-d', 'memory_limit=512M', $this->projectDir . '/bin/console'];
        $this->mode = Helper::determineMode();
        $this->destination = Helper::determineDestination($this->projectDir);
        if ($this->destination !== null && !is_dir($this->destination)) {
            mkdir($this->destination, 0777, true);
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CreateRoleEvent::class => 'onCreated',
            PublishRoleDraftEvent::class => 'onPublished',
            UpdateRoleDraftEvent::class => 'onUpdated',
            BeforeDeleteRoleEvent::class => 'onBeforeDeleted',
        ];
    }

    public function onCreated(CreateRoleEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('role')) {
            return;
        }

        $this->logger->info('IbexaAutomaticMigrationsBundle: CreateRoleEvent received', ['event' => get_class($event)]);

        // Skip in CLI to prevent creating redundant migrations when executing migrations that create/update roles
        if ($this->isCli) {
            $this->logger->info('IbexaAutomaticMigrationsBundle: Skipping in CLI to avoid redundant migrations during execution');
            return;
        }

        $role = $event->getRoleDraft();
        $this->logger->info('CreateRoleEvent received', ['id' => $role->id, 'identifier' => $role->identifier]);

        $this->generateMigration($role, 'create');
    }

    public function onPublished(PublishRoleDraftEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('role')) {
            return;
        }

        $this->logger->info('IbexaAutomaticMigrationsBundle: PublishRoleDraftEvent received', ['event' => get_class($event)]);

        // Skip in CLI to prevent creating redundant migrations when executing migrations that create/update roles
        if ($this->isCli) {
            $this->logger->info('IbexaAutomaticMigrationsBundle: Skipping in CLI to avoid redundant migrations during execution');
            return;
        }

        $role = $event->getRoleDraft();
        $this->logger->info('PublishRoleDraftEvent received', ['id' => $role->id, 'identifier' => $role->identifier]);

        // Determine if this is a new role or an update to an existing one
        // Check if there are existing migration files for this role identifier
        $existingFiles = [];
        $files = glob($this->destination . DIRECTORY_SEPARATOR . '*.{yml,yaml}', GLOB_BRACE);
        foreach ($files as $file) {
            $filename = basename($file);
            if (str_contains($filename, '_role_') && str_contains($filename, $role->identifier)) {
                $existingFiles[] = $file;
            }
        }
        $isNewRole = empty($existingFiles);
        $mode = $isNewRole ? 'create' : 'update';

        $this->logger->info('Determined migration mode based on existing files', [
            'mode' => $mode,
            'identifier' => $role->identifier,
            'existing_files_count' => count($existingFiles),
            'is_new' => $isNewRole
        ]);

        $this->generateMigration($role, $mode);
    }

    public function onUpdated(UpdateRoleDraftEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('role')) {
            return;
        }

        $this->logger->info('IbexaAutomaticMigrationsBundle: UpdateRoleDraftEvent received', ['event' => get_class($event)]);

        // Skip in CLI to prevent creating redundant migrations when executing migrations that create/update roles
        if ($this->isCli) {
            $this->logger->info('IbexaAutomaticMigrationsBundle: Skipping in CLI to avoid redundant migrations during execution');
            return;
        }

        $role = $event->getUpdatedRoleDraft();
        $this->logger->info('UpdateRoleDraftEvent received', ['id' => $role->id, 'identifier' => $role->identifier]);

        $this->generateMigration($role, 'update');
    }

    public function onBeforeDeleted(BeforeDeleteRoleEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('role')) {
            return;
        }

        $this->logger->info('IbexaAutomaticMigrationsBundle: BeforeDeleteRoleEvent received', ['event' => get_class($event)]);

        // Skip in CLI to prevent creating redundant migrations when executing migrations that delete roles
        if ($this->isCli) {
            $this->logger->info('IbexaAutomaticMigrationsBundle: Skipping in CLI to avoid redundant migrations during execution');
            return;
        }

        $role = $event->getRole();
        $this->logger->info('BeforeDeleteRoleEvent received', ['id' => $role->id, 'identifier' => $role->identifier]);

        // Generate delete migration BEFORE the role is deleted
        $this->generateMigration($role, 'delete');
    }

    private function generateMigration(\Ibexa\Contracts\Core\Repository\Values\User\Role $role, string $mode): void
    {
        if ($this->destination === null) {
            $this->logger->info('Skipping migration generation - no destination resolved');
            return;
        }
        $this->logger->info('Starting role migration generation', ['mode' => $mode, 'identifier' => $role->identifier, 'id' => $role->id]);

        if ($this->mode !== 'kaliop' && $this->mode !== 'ibexa') {
            $this->logger->info('Skipping migration generation - not using kaliop or ibexa mode', ['current_mode' => $this->mode]);
            return;
        }

        try {
            $matchValue = $role->identifier;
            $name = 'auto_role_' . $mode . '_' . (string) $matchValue;
            $manifestKey = $name;
            $reusableFile = $this->reusableRecordedFile($manifestKey);
            if ($this->mode === 'kaliop' && $reusableFile !== null) {
                $name = pathinfo($reusableFile, PATHINFO_FILENAME);
            } elseif ($this->mode === 'kaliop' && $this->hasRecordedEntry($manifestKey)) {
                // Manifest entry exists but on-disk hash differs: never overwrite.
                $name .= '_' . date('YmdHis');
            }

            if ($this->mode === 'kaliop') {
                $inputArray = [
                    '--format' => 'yml',
                    '--type' => 'role',
                    '--mode' => $mode,
                    '--match-type' => 'identifier',
                    '--match-value' => (string) $matchValue,
                    'bundle' => $this->destination,
                    'name' => $name,
                ];
                $command = 'kaliop:migration:generate';
            } elseif ($this->mode === 'ibexa') {
                $now = new \DateTime();
                $inputArray = [
                    '--format' => 'yaml',
                    '--type' => 'role',
                    '--mode' => $mode,
                    '--match-property' => 'identifier',
                    '--value' => (string) $matchValue,
                    '--file' => $reusableFile ?? $now->format('Y_m_d_H_i_s_') . $name . '.yaml',
                ];
                $command = 'ibexa:migrations:generate';
            }

            $flags = [];
            foreach ($inputArray as $k => $v) {
                if (str_starts_with((string) $k, '--') || str_starts_with((string) $k, '-')) {
                    $flags[] = $k . '=' . $v;
                }
            }
            $cmd = array_merge($this->consoleCommand, [
                $command,
            ], $flags);
            if ($this->mode === 'kaliop') {
                $cmd = array_merge($cmd, [$this->destination, $name]);
            }
            $this->migrationRunner->run($cmd, $this->projectDir);
            $code = $this->migrationRunner->getExitCode();
            $this->logger->info('Role migration generate process finished (' . $mode . ')', ['name' => $name, 'code' => $code, 'output' => $this->migrationRunner->getOutput(), 'error' => $this->migrationRunner->getErrorOutput()]);
            if ($code == 0) {
                if ($this->mode === 'ibexa') {
                    $fileName = $inputArray['--file'];
                    $this->logger->info('Using specified filename for ibexa', ['fileName' => $fileName]);
                } else {
                    // Find the newest migration file in the destination directory for kaliop
                    $files = glob($this->destination . DIRECTORY_SEPARATOR . '*.{yml,yaml}', GLOB_BRACE);
                    $latestFile = '';
                    $latestTime = 0;
                    foreach ($files as $file) {
                        $mtime = filemtime($file);
                        if ($mtime > $latestTime) {
                            $latestTime = $mtime;
                            $latestFile = $file;
                        }
                    }
                    if ($latestFile) {
                        $fileName = basename($latestFile);
                        $this->logger->info('Newest migration file found for kaliop', ['fileName' => $fileName, 'path' => $latestFile]);
                    } else {
                        $this->logger->warning('No migration files found after generation for kaliop');
                        return;
                    }
                }

                $fullPath = $this->destination . DIRECTORY_SEPARATOR . $fileName;
                if ($this->mode === 'kaliop' && !Helper::fixKaliopMigrationYaml($fullPath, $this->logger)) {
                    return;
                }
                $this->recordGeneratedMigration($manifestKey, $fullPath);
                $md5 = md5_file($fullPath);
                try {
                    if ($this->mode === 'ibexa') {
                        $conn = $this->container->get('doctrine.dbal.default_connection');
                        $table = 'ibexa_migrations';
                        $data = [
                            'executed_at' => new \DateTime(),
                            'execution_time' => null
                        ];
                        $identifier = ['name' => $fileName];
                        $affected = $conn->update($table, $data, $identifier);
                        if ($affected === 0) {
                            // Row not found, insert
                            $conn->insert($table, array_merge($identifier, $data));
                        }
                    } elseif ($this->mode === 'kaliop') {
                        $conn = $this->container->get('doctrine.dbal.default_connection');
                        $table = 'kaliop_migrations';
                        $data = [
                            'execution_date' => time(),
                            'status' => 2  // STATUS_DONE
                        ];
                        $identifier = ['migration' => $fileName];
                        $affected = $conn->update($table, $data, $identifier);
                        if ($affected === 0) {
                            // Row not found, insert
                            $conn->insert($table, array_merge($identifier, $data, [
                                'md5' => md5_file($fullPath),
                                'path' => $fullPath,
                                'execution_error' => null
                            ]));
                        }
                        $this->logger->info('Migration marked as executed in DB', ['filename' => $fileName, 'table' => $table, 'action' => $affected > 0 ? 'updated' : 'inserted']);
                    }
                    $this->logger->info('Migration marked as executed', ['filename' => $fileName, 'mode' => $this->mode]);
                } catch (\Throwable $e) {
                    $this->logger->warning('Failed to mark migration as executed', ['exception' => $e->getMessage()]);
                }
            } else {
                $this->logger->error('Role migration generation failed', ['code' => $code, 'error' => $this->migrationRunner->getErrorOutput()]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to generate role migration programmatically', ['mode' => $mode, 'exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
        }
    }
}
