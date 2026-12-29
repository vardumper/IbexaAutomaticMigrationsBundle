<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\EventListener;

use Ibexa\Contracts\Core\Repository\Events\Section\BeforeDeleteSectionEvent;
use Ibexa\Contracts\Core\Repository\Events\Section\CreateSectionEvent;
use Ibexa\Contracts\Core\Repository\Events\Section\UpdateSectionEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use vardumper\IbexaAutomaticMigrationsBundle\Helper\Helper;
use vardumper\IbexaAutomaticMigrationsBundle\Process\MigrationRunnerInterface;
use vardumper\IbexaAutomaticMigrationsBundle\Process\SymfonyProcessRunner;
use vardumper\IbexaAutomaticMigrationsBundle\Service\RecordingManifest;
use vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService;

final class SectionListener
{
    use CoalescesRecordedMigrations;

    private bool $isCli = false;
    private ?string $mode = null;
    private string $projectDir;
    private ?string $destination;
    /** @phpstan-ignore property.onlyWritten */
    private ContainerInterface $container;
    /** @var array<string> */
    private array $consoleCommand;
    private MigrationRunnerInterface $migrationRunner;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly SettingsService $settingsService,
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
        #[Autowire(service: 'service_container')]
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

    #[AsEventListener(CreateSectionEvent::class)]
    public function onCreated(CreateSectionEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('section')) {
            return;
        }

        if ($this->isCli) {
            return;
        }

        $this->generateMigration($event->getSection(), 'create');
    }

    #[AsEventListener(UpdateSectionEvent::class)]
    public function onUpdated(UpdateSectionEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('section')) {
            return;
        }

        if ($this->isCli) {
            return;
        }

        $this->generateMigration($event->getSection(), 'update');
    }

    #[AsEventListener(BeforeDeleteSectionEvent::class)]
    public function onBeforeDeleted(BeforeDeleteSectionEvent $event): void
    {
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev' || !$this->settingsService->isEnabled() || !$this->settingsService->isTypeEnabled('section')) {
            return;
        }

        if ($this->isCli) {
            return;
        }

        $this->generateMigration($event->getSection(), 'delete');
    }

    private function generateMigration(\Ibexa\Contracts\Core\Repository\Values\Content\Section $section, string $mode): void
    {
        if ($this->destination === null) {
            $this->logger->info('Skipping migration generation - no destination resolved');
            return;
        }
        $this->logger->info('Starting section migration generation', ['mode' => $mode, 'identifier' => $section->identifier, 'id' => $section->id]);

        if ($this->mode !== 'kaliop' && $this->mode !== 'ibexa') {
            $this->logger->info('Skipping migration generation - not using kaliop or ibexa mode', ['current_mode' => $this->mode]);
            return;
        }

        try {
            $matchValue = $section->identifier;
            $name = Helper::slugifyMigrationName('auto_section_' . $mode . '_' . (string) $matchValue);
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
                    '--type' => 'section',
                    '--mode' => $mode,
                    '--match-type' => 'section_identifier',
                    '--match-value' => (string) $matchValue,
                    'bundle' => $this->destination,
                    'name' => $name,
                ];
                $command = 'kaliop:migration:generate';
            } elseif ($this->mode === 'ibexa') {
                $now = new \DateTime();
                $inputArray = [
                    '--format' => 'yaml',
                    '--type' => 'section',
                    '--mode' => $mode,
                    '--match-property' => 'section_identifier',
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
            $this->logger->info('Section migration generate process finished (' . $mode . ')', ['name' => $name, 'code' => $code, 'output' => $this->migrationRunner->getOutput(), 'error' => $this->migrationRunner->getErrorOutput()]);
            if ($code == 0) {
                $fileName = $this->mode === 'ibexa' ? $inputArray['--file'] : null;
                if ($fileName === null) {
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
                    $fileName = $latestFile !== '' ? basename($latestFile) : null;
                }
                if ($fileName !== null) {
                    $this->recordGeneratedMigration($manifestKey, $this->destination . DIRECTORY_SEPARATOR . $fileName);
                }
            } else {
                $this->logger->error('Section migration generation failed', ['code' => $code, 'error' => $this->migrationRunner->getErrorOutput()]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Failed to generate section migration programmatically', ['mode' => $mode, 'exception' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
        }
    }
}
