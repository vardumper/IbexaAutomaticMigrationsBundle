<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

final class SettingsService
{
    private string $settingsFile;

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        string $projectDir,
        private readonly bool $defaultEnabled,
        private readonly array $defaultTypes,
    ) {
        $this->settingsFile = $projectDir . '/var/ibexa_automatic_migrations_settings.yaml';
    }

    public function getSettings(): array
    {
        if (!\file_exists($this->settingsFile)) {
            return [
                'enabled' => $this->defaultEnabled,
                /** Recording is off by default: no migration files are generated */
                /** until an admin explicitly presses Record. */
                'recording' => false,
                'types' => $this->defaultTypes,
            ];
        }

        $settings = Yaml::parseFile($this->settingsFile);

        return [
            'enabled' => $settings['enabled'] ?? $this->defaultEnabled,
            'recording' => $settings['recording'] ?? false,
            'types' => \array_merge($this->defaultTypes, $settings['types'] ?? []),
        ];
    }

    public function saveSettings(array $settings): void
    {
        $current = $this->getSettings();
        $settings = \array_merge($current, $settings);
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->settingsFile, Yaml::dump($settings));
    }

    public function setRecording(bool $recording): void
    {
        $this->saveSettings(['recording' => $recording]);
    }

    public function isRecording(): bool
    {
        return $this->getSettings()['recording'];
    }

    public function isEnabled(): bool
    {
        /** Recording requires the dev environment, the master `enabled` flag, */
        /** and an explicitly started recording session (Record button). */
        $env = $_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null;
        if ($env !== 'dev') {
            return false;
        }
        $settings = $this->getSettings();
        return $settings['enabled'] && $settings['recording'];
    }

    public function isTypeEnabled(string $type): bool
    {
        $types = $this->getSettings()['types'];

        return $types[$type] ?? false;
    }
}
