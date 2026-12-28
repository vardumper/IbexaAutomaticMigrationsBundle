<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\Controller;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Table;
use Exception;
use Ibexa\Contracts\AdminUi\Controller\Controller;
use Ibexa\Contracts\Core\Repository\PermissionResolver;
use Ibexa\Contracts\Migration\Metadata\Storage\MetadataStorage;
use Ibexa\Migration\Metadata\ExecutionResult;
use Ibexa\Migration\MigrationService;
use Pagerfanta\Adapter\ArrayAdapter;
use Pagerfanta\Pagerfanta;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Throwable;
use vardumper\IbexaAutomaticMigrationsBundle\Helper\Helper;
use vardumper\IbexaAutomaticMigrationsBundle\Process\MigrationRunnerInterface;
use vardumper\IbexaAutomaticMigrationsBundle\Process\SymfonyProcessRunner;
use vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService;

#[AsController]
final class MigrationsController extends Controller
{
    private string $projectDir;

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
        #[Autowire(service: 'ibexa.api.storage_engine.legacy.connection')]
        private readonly Connection $connection,
        private readonly SettingsService $settingsService,
        private readonly ?MigrationService $migrationService = null,
        private readonly ?MetadataStorage $metadataStorage = null,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
        private readonly ?PermissionResolver $permissionResolver = null,
        private readonly ?MigrationRunnerInterface $migrationRunner = null,
        private readonly ?Closure $modeResolver = null,
    ) {
        $this->projectDir = \rtrim($projectDir, DIRECTORY_SEPARATOR);
    }

    private function requireAccess(): void
    {
        if ($this->permissionResolver !== null && !$this->permissionResolver->hasAccess('setup', 'system_info')) {
            throw new AccessDeniedHttpException();
        }
    }

    private function requireValidCsrf(Request $request): void
    {
        if ($this->csrfTokenManager === null) {
            return;
        }
        $token = $request->request->get('_csrf_token');
        if (!\is_string($token) || !$this->csrfTokenManager->isTokenValid(new CsrfToken('ibexa_automatic_migrations', $token))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
    }

    #[Route('/migrations/recording', name: 'migrations_recording_toggle', methods: ['POST'])]
    public function toggleRecordingAction(Request $request): Response
    {
        $this->requireAccess();
        $this->requireValidCsrf($request);
        $this->settingsService->setRecording(!$this->settingsService->isRecording());
        $this->addFlash('success', $this->settingsService->isRecording() ? 'Recording started.' : 'Recording stopped.');
        $referer = $request->headers->get('referer');
        return $referer !== null && $referer !== '' ? $this->redirect($referer) : $this->redirectToRoute('migrations_list');
    }

    #[Route('/migrations', name: 'migrations_list')]
    public function listAction(Request $request): Response
    {
        $this->requireAccess();
        $page = $request->query->getInt('page', 1);
        $sort = $request->query->get('sort', 'name');
        $direction = $request->query->get('direction', 'asc');
        
        /** Handle POST actions */
        if ($request->isMethod('POST')) {
            $this->requireValidCsrf($request);
            $action = $request->request->get('bulk-action');
            $selectedMigrations = $request->request->all('migrations');
            
            if (!empty($selectedMigrations) && $action) {
                $this->handleBulkAction($action, $selectedMigrations);
                
                /** Redirect to refresh the page */
                return $this->redirectToRoute('migrations_list', [
                    'page' => $page,
                    'sort' => $sort,
                    'direction' => $direction,
                ]);
            }
        }
        
        $mode = Helper::determineMode();
        $destination = Helper::determineDestination($this->projectDir);
        if ($mode === 'ibexa') {
            if ($this->migrationService === null || $this->metadataStorage === null) {
                throw new RuntimeException('ibexa/migrations services are not available.');
            }
            $all = $this->migrationService->listMigrations();
            /** Add execution status to each migration */
            $executedMigrations = $this->metadataStorage->getExecutedMigrations();
            $migrationsWithStatus = [];
            foreach ($all as $migration) {
                $path = $destination . DIRECTORY_SEPARATOR . $migration->getName();
                $createdAt = null;
                if (\file_exists($path)) {
                    /** Use file modification time as it's more reliable than creation time */
                    $createdAt = filemtime($path);
                }
                $executedAt = null;
                if ($executedMigrations->hasMigration($migration->getName())) {
                    $executedMigration = $executedMigrations->getMigration($migration->getName());
                    $executedAt = $executedMigration->getExecutedAt();
                }
                $migrationsWithStatus[] = [
                    'migration' => $migration,
                    'isApplied' => $this->migrationService->isMigrationExecuted($migration),
                    'createdAt' => $createdAt,
                    'executedAt' => $executedAt,
                ];
            }
        } elseif ($mode === 'kaliop') {
            /** Kaliop mode: scan migration files and check status via CLI */
            $migrationsWithStatus = $this->getKaliopMigrationsWithStatus($destination);
        } else {
            throw new RuntimeException('Neither ibexa/migrations nor kaliop/ibexa-migration-bundle is installed. Please install one of them to use the Migrations functionality.');
        }
        
        /** Sort the migrations */
        \usort($migrationsWithStatus, function (array $first, array $second) use ($sort, $direction) {
            $valueA = $this->getSortValue($first, $sort);
            $valueB = $this->getSortValue($second, $sort);
            
            if ($direction === 'desc') {
                return $valueB <=> $valueA;
            }
            return $valueA <=> $valueB;
        });
        
        $paginator = new Pagerfanta(new ArrayAdapter($migrationsWithStatus));
        $paginator->setMaxPerPage(25);
        $paginator->setCurrentPage($page);
        return $this->render('@IbexaAutomaticMigrationsBundle/migrations/list.twig', [
            'migrations' => $paginator,
            'sort' => $sort,
            'direction' => $direction,
            'mode' => $mode,
        ]);
    }

    #[Route('/migrations/settings', name: 'migrations_settings')]
    public function settingsAction(Request $request): Response
    {
        $this->requireAccess();
        $settings = $this->settingsService->getSettings();

        if ($request->isMethod('POST')) {
            $this->requireValidCsrf($request);
            $settings['enabled'] = $request->request->getBoolean('enabled');
            $settings['types']['content'] = $request->request->getBoolean('content');
            $settings['types']['content_type'] = $request->request->getBoolean('content_type');
            $settings['types']['content_type_group'] = $request->request->getBoolean('content_type_group');
            $settings['types']['section'] = $request->request->getBoolean('section');
            $settings['types']['object_state'] = $request->request->getBoolean('object_state');
            $settings['types']['object_state_group'] = $request->request->getBoolean('object_state_group');
            $settings['types']['user'] = $request->request->getBoolean('user');
            $settings['types']['user_group'] = $request->request->getBoolean('user_group');
            $settings['types']['role'] = $request->request->getBoolean('role');
            $settings['types']['language'] = $request->request->getBoolean('language');
            $settings['types']['url'] = $request->request->getBoolean('url');

            $this->settingsService->saveSettings($settings);

            $this->addFlash('success', 'Settings saved successfully.');

            return $this->redirectToRoute('migrations_settings');
        }

        return $this->render('@IbexaAutomaticMigrationsBundle/migrations/settings.twig', [
            'settings' => $settings,
        ]);
    }
    
    private function getSortValue(array $migrationData, string $sort): mixed
    {
        return match ($sort) {
            'name' => $this->migrationName($migrationData['migration']),
            'status' => $migrationData['isApplied'] ? 1 : 0,
            'createdAt' => $migrationData['createdAt'] ?? 0,
            'executedAt' => $migrationData['executedAt'] ? $migrationData['executedAt']->getTimestamp() : 0,
            default => $this->migrationName($migrationData['migration']),
        };
    }

    /**
     * Kaliop mode stores a plain stdClass (['name' => $name]) while Ibexa mode
     * stores an Ibexa\Contracts\Migration\Metadata\Migration with getName().
     */
    private function migrationName(object $migration): string
    {
        return $migration instanceof \stdClass ? $migration->name : $migration->getName();
    }
    
    /**
     * The Kaliop bundle only creates kaliop_migrations lazily when its CLI
     * runs; bulk actions from the admin UI must not assume it exists.
     * Mirrors vardumper/ibexa-migration-bundle's Migration::createTable().
     */
    private function ensureKaliopMigrationsTable(): void
    {
        $schemaManager = $this->connection->createSchemaManager();
        if ($schemaManager->tablesExist(['kaliop_migrations'])) {
            return;
        }

        $table = new Table('kaliop_migrations');
        $table->addColumn('migration', 'string', ['length' => 255]);
        $table->addColumn('path', 'string', ['length' => 4000]);
        $table->addColumn('md5', 'string', ['length' => 32]);
        $table->addColumn('execution_date', 'integer', ['notnull' => false]);
        $table->addColumn('status', 'integer', ['default' => 0]); // STATUS_TODO
        $table->addColumn('execution_error', 'string', ['length' => 4000, 'notnull' => false]);
        $table->setPrimaryKey(['migration']);
        $schemaManager->createTable($table);
    }

    /**
     * Returns an array of migrations with status for Kaliop mode.
     */
    private function getKaliopMigrationsWithStatus(string $destination): array
    {
        $migrationsWithStatus = [];
        $conn = $this->connection;
        $dbMigrations = [];
        try {
            $sql = "SELECT migration, status, execution_date FROM kaliop_migrations";
            $stmt = $conn->executeQuery($sql);
            while ($row = $stmt->fetchAssociative()) {
                $dbMigrations[$row['migration']] = $row;
            }
        } catch (Exception $e) {
            /** Table may not exist */
        }

        /** Find migration files */
        $files = \glob($destination . DIRECTORY_SEPARATOR . '*.{php,yml,yaml}', GLOB_BRACE);
        foreach ($files as $file) {
            $name = \basename($file);
            $createdAt = filemtime($file);
            $isExecuted = false;
            $executedAt = null;
            if (isset($dbMigrations[$name])) {
                $isExecuted = $dbMigrations[$name]['status'] == 2; // STATUS_DONE
                if ($isExecuted && $dbMigrations[$name]['execution_date']) {
                    $executedAt = DateTimeImmutable::createFromFormat('U', (string)$dbMigrations[$name]['execution_date']);
                }
            }
            $migrationsWithStatus[] = [
                'migration' => (object)['name' => $name],
                'isApplied' => $isExecuted,
                'createdAt' => $createdAt,
                'executedAt' => $executedAt,
            ];
        }
        return $migrationsWithStatus;
    }
    
    private function resolveMode(): ?string
    {
        return $this->modeResolver !== null ? ($this->modeResolver)() : Helper::determineMode();
    }

    private function handleBulkAction(string $action, array $migrationNames): void
    {
        $mode = $this->resolveMode();
        if ($mode === 'ibexa') {
            if ($this->migrationService === null || $this->metadataStorage === null) {
                throw new RuntimeException('ibexa/migrations services are not available.');
            }
            foreach ($migrationNames as $migrationName) {
                $migration = $this->migrationService->findOneByName($migrationName);
                if (!$migration) {
                    continue; // Skip if migration not found
                }
                
                switch ($action) {
                    case 'execute':
                        if (!$this->migrationService->isMigrationExecuted($migration)) {
                            try {
                                $this->migrationService->executeOne($migration);
                            } catch (Exception $e) {
                                /** Log error but continue with other migrations */
                                error_log("Failed to execute migration {$migrationName}: " . $e->getMessage());
                            }
                        }
                        break;
                        
                    case 'mark_executed':
                        if (!$this->migrationService->isMigrationExecuted($migration)) {
                            $result = new ExecutionResult($migrationName);
                            $result->setExecutedAt(new DateTimeImmutable());
                            $this->metadataStorage->complete($result);
                        }
                        break;
                        
                    case 'mark_pending':
                        /** Clear only this migration's metadata row. The old */
                        /** reset()+re-execute-everything routine was destructive. */
                        $this->connection->delete('ibexa_migrations', ['name' => $migrationName]);
                        break;
                        
                    case 'delete':
                        if ($this->migrationService->isMigrationExecuted($migration)) {
                            $this->addFlash('warning', \sprintf('Migration "%s" is already applied and cannot be deleted.', $migrationName));
                            break;
                        }
                        $destination = Helper::determineDestination($this->projectDir);
                        if ($destination !== null) {
                            $file = $destination . DIRECTORY_SEPARATOR . $migrationName;
                            if (\is_file($file)) {
                                \unlink($file);
                            }
                        }
                        $this->connection->delete('ibexa_migrations', ['name' => $migrationName]);
                        break;
                }
            }
        } elseif ($mode === 'kaliop') {
            $destination = Helper::determineDestination($this->projectDir);
            if ($destination === null) {
                return;
            }
            foreach ($migrationNames as $migrationName) {
                switch ($action) {
                    case 'execute':
                        $runner = $this->migrationRunner ?? new SymfonyProcessRunner();
                        $runner->run(['php', $this->projectDir . '/bin/console', 'kaliop:migration:migration', 'execute', $migrationName, $destination, '--no-interaction'], $this->projectDir);
                        if ($runner->getExitCode() !== 0) {
                            error_log("Failed to execute kaliop migration {$migrationName}: " . $runner->getErrorOutput());
                        }
                        break;
                    case 'mark_executed':
                        $this->ensureKaliopMigrationsTable();
                        $conn = $this->connection;
                        $table = 'kaliop_migrations';
                        $data = [
                            'execution_date' => \time(),
                            'status' => 2  // STATUS_DONE
                        ];
                        $identifier = ['migration' => $migrationName];
                        $affected = $conn->update($table, $data, $identifier);
                        if ($affected === 0) {
                            /** Row not found, insert */
                            $fullPath = $destination . DIRECTORY_SEPARATOR . $migrationName;
                            $conn->insert($table, \array_merge($identifier, $data, [
                                'md5' => \file_exists($fullPath) ? \md5_file($fullPath) : '',
                                'path' => $fullPath,
                                'execution_error' => null
                            ]));
                        }
                        break;
                    case 'mark_pending':
                        /** For Kaliop, mark as pending by setting status to TODO */
                        $this->ensureKaliopMigrationsTable();
                        $conn = $this->connection;
                        $table = 'kaliop_migrations';
                        $data = [
                            'status' => 0  // STATUS_TODO
                        ];
                        $identifier = ['migration' => $migrationName];
                        $affected = $conn->update($table, $data, $identifier);
                        if ($affected === 0) {
                            /** Row not found, insert with TODO */
                            $fullPath = $destination . DIRECTORY_SEPARATOR . $migrationName;
                            $conn->insert($table, \array_merge($identifier, $data, [
                                'execution_date' => null,
                                'md5' => \file_exists($fullPath) ? \md5_file($fullPath) : '',
                                'path' => $fullPath,
                                'execution_error' => null
                            ]));
                        }
                        break;
                    case 'delete':
                        try {
                            $row = $this->connection->fetchAssociative('SELECT status FROM kaliop_migrations WHERE migration = ?', [$migrationName]);
                            if (($row['status'] ?? null) == 2) {
                                $this->addFlash('warning', \sprintf('Migration "%s" is already applied and cannot be deleted.', $migrationName));
                                break;
                            }
                        } catch (Throwable) {
                            /** Table may not exist; fall through to file deletion. */
                        }
                        $file = $destination . DIRECTORY_SEPARATOR . $migrationName;
                        if (\is_file($file)) {
                            \unlink($file);
                        }
                        try {
                            $this->connection->delete('kaliop_migrations', ['migration' => $migrationName]);
                        } catch (Throwable) {
                        }
                        break;
                }
            }
        }
    }
}
