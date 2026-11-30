<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

/**
 * Zweck: Übersetzt den technischen Capability-Snapshot in einen kleinen Urlaubsplaner-Vertrag.
 * Vertrag: Fehlende Kalenderintegration ist ein zulässiger Standalone-Zustand; sie ändert keine Urlaubsrechte.
 */
final class IntegrationStatusService {
    public function __construct(private IntegrationCapabilityGateway $capabilities) {
    }

    /** @return array{available:bool,providers:list<string>} */
    public function calendarConflictCheck(): array
    {
        // Skip if IntegrationCapabilities class is not available
        // Standalone-Zustand: fehlende Provider-Klassen sind gültig
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilities'))
        {
            return [
                'available' => false,
                'providers' => [],
            ];
        }

        // Skip if constant is not defined (defensive check)
        if (!defined('OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilities::SCHEDULE_CONFLICT_READ'))
        {
            return [
                'available' => false,
                'providers' => [],
            ];
        }

        $key = \OCA\FlzOrganization\PublicApi\V1\IntegrationCapabilities::SCHEDULE_CONFLICT_READ;
        $snapshot = $this->capabilities->query([$key]);
        $providers = $snapshot[$key] ?? [];

        return [
            'available' => $providers !== [],
            'providers' => $providers,
        ];
    }
}
