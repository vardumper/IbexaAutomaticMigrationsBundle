<?php

declare(strict_types=1);

namespace vardumper\IbexaAutomaticMigrationsBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use vardumper\IbexaAutomaticMigrationsBundle\Service\SettingsService;

/**
 * Exposes the current recording state to Twig templates, e.g. for the
 * top-bar Record/Stop button rendered through the
 * `admin-ui-header-user-menu-middle` component group.
 */
final class RecordingStateExtension extends AbstractExtension
{
    public function __construct(
        private readonly SettingsService $settingsService,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('automatic_migrations_is_recording', fn (): bool => $this->settingsService->isRecording()),
        ];
    }
}
