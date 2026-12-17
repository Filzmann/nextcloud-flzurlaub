<?php

declare(strict_types=1);

/**
 * Zweck: Regressionstest für den V1-Holiday-Consumer der Urlaubsplanung.
 *
 * Vertrag: Ist flz_organization aktiviert, der V1-Vertrag kompatibel und ein
 * gecachter Jahreskalender vorhanden, muss OrganizationHolidayCalendarService::forYear()
 * den Snapshot liefern (cacheStatus != 'unavailable'). Ein TypeError im
 * resolveProvider() darf nicht still zu null werden.
 */

namespace Psr\Log {
    interface LoggerInterface {
        public function warning(string|\Stringable $message, array $context = []): void;
    }
}

namespace OCA\FlzOrganization\AppInfo {
    final class Application {
        public const APP_ID = 'flz_organization';
    }
}

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IConfig {
        public function getSystemValueString(string $key, string $default = ''): string;
    }
    final class Server {
        /** @var array<string, mixed> */
        public static array $services = [];
        public static function get(string $class): mixed {
            if (array_key_exists($class, self::$services)) {
                return self::$services[$class];
            }
            throw new \RuntimeException('unbekannter Dienst: ' . $class);
        }
    }
}

namespace OCP\Http\Client {
    interface IClientService {}
}

namespace OCP\App {
    interface IAppManager {
        public function getEnabledApps(): array;
    }
}

namespace OCP\AppFramework\Utility {
    interface ITimeFactory {
        public function getTime(): int;
    }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzOrganization\Calendar\CalendarContextSettingsService;
    use OCA\FlzOrganization\Calendar\HolidayCalendar;
    use OCA\FlzOrganization\Calendar\HolidayCalendarCacheStore;
    use OCA\FlzOrganization\Calendar\HolidayCalendarService as OrgHolidayCalendarService;
    use OCA\FlzOrganization\Calendar\OpenHolidaysClient;
    use OCA\FlzOrganization\PublicApi\V1\HolidayCalendarProvider;
    use OCA\FlzUrlaub\Service\OrganizationHolidayCalendarService;

    $appConfig = new class implements \OCP\IAppConfig {
        /** @var array<string, array<string, string>> */
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string {
            return $this->values[$appId][$key] ?? $default;
        }
        public function setValueString(string $appId, string $key, string $value): void {
            $this->values[$appId][$key] = $value;
        }
    };
    $systemConfig = new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string {
            return $default;
        }
    };
    $time = new class implements \OCP\AppFramework\Utility\ITimeFactory {
        public function getTime(): int {
            return strtotime('2026-12-03 12:00:00 UTC');
        }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        /** @var list<string> */
        public array $warnings = [];
        public function warning(string|\Stringable $message, array $context = []): void {
            $this->warnings[] = (string)$message;
        }
    };

    $contexts = new CalendarContextSettingsService($appConfig, $systemConfig);
    $cache = new HolidayCalendarCacheStore($appConfig);
    $orgService = new OrgHolidayCalendarService(
        new OpenHolidaysClient(new class implements \OCP\Http\Client\IClientService {}),
        $cache,
        $contexts,
        $time,
        $logger,
    );

    // Frischen Cache-Eintrag für 2026 vorbefüllen: Abrufpfad ohne HTTP.
    $context = $contexts->context();
    $cache->save(HolidayCalendar::get([
        'year' => 2026,
        'context' => $context->toArray(),
        'fetchedAt' => '2026-12-03T11:00:00+00:00',
        'refreshAttemptedAt' => '2026-12-03T11:00:00+00:00',
        'source' => ['name' => 'OpenHolidays API', 'url' => 'https://www.openholidaysapi.org/', 'license' => 'ODbL'],
        'schoolHolidays' => [['name' => 'Winterferien', 'startDate' => '2026-02-02', 'endDate' => '2026-02-07']],
        'publicHolidays' => [['name' => 'Internationaler Frauentag', 'startDate' => '2026-03-08', 'endDate' => '2026-03-08']],
        'cacheStatus' => 'fresh',
    ]));

    \OCP\Server::$services[HolidayCalendarProvider::class] = new HolidayCalendarProvider($orgService);

    $apps = new class implements \OCP\App\IAppManager {
        public function getEnabledApps(): array {
            return ['flzurlaub', 'flz_organization'];
        }
    };
    $service = new OrganizationHolidayCalendarService($apps, $logger);

    $result = $service->forYear(2026);
    if ($result === null) {
        throw new RuntimeException(
            'forYear() liefert null, obwohl Provider aktiv und Cache gefüllt ist. Geloggte Warnungen: '
            . implode('; ', $logger->warnings)
        );
    }
    if (($result['cacheStatus'] ?? '') === 'unavailable' || ($result['cacheStatus'] ?? '') === '') {
        throw new RuntimeException('forYear() meldet unavailable trotz gefülltem Cache.');
    }
    if (($result['publicHolidays'][0]['name'] ?? '') !== 'Internationaler Frauentag'
        || ($result['schoolHolidays'][0]['name'] ?? '') !== 'Winterferien') {
        throw new RuntimeException('forYear() verliert die Holiday-Daten des Snapshots.');
    }

    // Guard bleibt bestehen: ohne aktivierte Provider-App liefert forYear() null (Standalone-Zustand).
    $appsOff = new class implements \OCP\App\IAppManager {
        public function getEnabledApps(): array {
            return ['flzurlaub'];
        }
    };
    $off = (new OrganizationHolidayCalendarService($appsOff, $logger))->forYear(2026);
    if ($off !== null) {
        throw new RuntimeException('Ohne aktiviertes flz_organization darf forYear() nur null liefern.');
    }

    echo "OrganizationHolidayCalendarServiceTest: OK\n";
}
