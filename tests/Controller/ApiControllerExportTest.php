<?php

declare(strict_types=1);

namespace OCP
{
    interface IRequest
    {
    }
    interface IUser
    {
        public function getUID(): string;
    }
    interface IL10N
    {
        public function t(string $text, array $parameters = []): string;
    }
}
namespace OCP\EventDispatcher
{
    class Event
    {
        public function __construct()
        {
        }
    }
    interface IEventDispatcher
    {
        public function dispatchTyped(object $event): object;
    }
}
namespace OCP\AppFramework
{
    class Controller
    {
        public function __construct(string $appId, \OCP\IRequest $request)
        {
        }
    }
    final class Http
    {
        public const STATUS_BAD_REQUEST = 400;
        public const STATUS_FORBIDDEN = 403;
        public const STATUS_INTERNAL_SERVER_ERROR = 500;
    }
}
namespace OCP\AppFramework\Http
{
    final class JSONResponse
    {
        public function __construct(private array $data = [], private int $status = 200)
        {
        }
        public function getData(): array
        {
            return $this->data;
        }
        public function getStatus(): int
        {
            return $this->status;
        }
    }
    final class DataDownloadResponse
    {
        public function __construct(private string $content, private string $filename, private string $contentType, private int $status = 200)
        {
        }
        public function getContent(): string
        {
            return $this->content;
        }
        public function getFilename(): string
        {
            return $this->filename;
        }
        public function getContentType(): string
        {
            return $this->contentType;
        }
        public function getStatus(): int
        {
            return $this->status;
        }
    }
}
namespace Psr\Log
{
    interface LoggerInterface
    {
        public function error(string $message, array $context = []): void;
    }
}
namespace OCA\FlzUrlaub\AppInfo
{
    final class Application
    {
        public const APP_ID = 'flzurlaub';
    }
}
namespace OCA\FlzUrlaub\Repository
{
    use OCA\FlzUrlaub\Model\Vacation;

    final class VacationRepository
    {
        /** @var array<string, list<Vacation>> */
        public array $byUid = [];
        public ?string $lastExportUid = null;

        /** @return list<Vacation> */
        public function findAllByEmployeeUid(string $employeeUid): array
        {
            $this->lastExportUid = $employeeUid;
            return $this->byUid[$employeeUid] ?? [];
        }
    }
}
namespace OCA\FlzUrlaub\Service
{
    final class VacationAccessService
    {
        public bool $allowed = true;
        public ?object $user = null;
        public function canView(): bool
        {
            return $this->allowed;
        }
        public function currentUser(): ?object
        {
            return $this->user;
        }
    }
    final class VacationTeamService
    {
    }
    final class IntegrationStatusService
    {
    }
    final class HolidayCalendarService
    {
    }
}
namespace
{
    use OCA\FlzUrlaub\Controller\ApiController;
    use OCA\FlzUrlaub\Model\Vacation;
    use OCA\FlzUrlaub\Repository\VacationRepository;
    use OCA\FlzUrlaub\Service\HolidayCalendarService;
    use OCA\FlzUrlaub\Service\IntegrationStatusService;
    use OCA\FlzUrlaub\Service\VacationAccessService;
    use OCA\FlzUrlaub\Service\VacationTeamService;

    $repo = new VacationRepository();
    $repo->byUid['alice'] = [
        Vacation::get(['id' => 1, 'employeeUid' => 'alice', 'startDate' => '2026-03-02', 'endDate' => '2026-03-06', 'status' => 'approved', 'note' => 'Synthetische Notiz']),
        Vacation::get(['id' => 2, 'employeeUid' => 'alice', 'startDate' => '2026-05-04', 'endDate' => '2026-05-04', 'status' => 'planned', 'note' => 'Zeile mit "Anführungszeichen", Komma' . "\n" . 'und Umbruch']),
        Vacation::get(['id' => 3, 'employeeUid' => 'alice', 'startDate' => '2026-06-01', 'endDate' => '2026-06-02', 'status' => 'planned', 'note' => '=SUM(A1:A2) Pfad\\Name']),
    ];
    $repo->byUid['bob'] = [
        Vacation::get(['id' => 9, 'employeeUid' => 'bob', 'startDate' => '2026-03-02', 'endDate' => '2026-03-03', 'status' => 'planned', 'note' => 'fremder Eintrag']),
    ];

    $access = new VacationAccessService();
    $access->user = new class implements \OCP\IUser
    {
        public function getUID(): string
        {
            return 'alice';
        }
    };

    $logger = new class implements \Psr\Log\LoggerInterface
    {
        public function error(string $message, array $context = []): void
        {
        }
    };
    $events = new class implements \OCP\EventDispatcher\IEventDispatcher
    {
        public function dispatchTyped(object $event): object
        {
            return $event;
        }
    };

    $controller = new ApiController(
        new class implements \OCP\IRequest
        {
        },
        $access,
        new \OCA\FlzUrlaub\Service\VacationService($repo, $events),
        new VacationTeamService(),
        new IntegrationStatusService(),
        new HolidayCalendarService(),
        $logger,
    );

    // 1) Nicht angemeldet: 403, Repository wird nicht angefasst.
    $access->allowed = false;
    $response = $controller->export('json');
    if ($response->getStatus() !== 403 || $repo->lastExportUid !== null)
    {
        throw new RuntimeException('export: verweigerter Aufruf muss 403 liefern und darf keine Daten lesen.');
    }
    $access->allowed = true;

    // 2) JSON-Export: nur eigene Urlaube, maschinenlesbar, Attachment-Dateiname.
    $response = $controller->export('json');
    if (!$response instanceof \OCP\AppFramework\Http\DataDownloadResponse)
    {
        throw new RuntimeException('export json: DataDownloadResponse erwartet.');
    }
    if ($repo->lastExportUid !== 'alice')
    {
        throw new RuntimeException('export json: Repository wurde mit fremder UID aufgerufen.');
    }
    if ($response->getContentType() !== 'application/json; charset=utf-8' || !str_contains($response->getFilename(), 'flzurlaub-export-alice-') || !str_ends_with($response->getFilename(), '.json'))
    {
        throw new RuntimeException('export json: Content-Type/Dateiname falsch.');
    }
    $payload = json_decode($response->getContent(), true);
    if (!is_array($payload) || ($payload['app'] ?? '') !== 'flzurlaub' || ($payload['employee_uid'] ?? '') !== 'alice' || !isset($payload['exported_at']) || count($payload['vacations'] ?? []) !== 3)
    {
        throw new RuntimeException('export json: Payload-Struktur falsch.');
    }
    foreach ($payload['vacations'] as $row)
    {
        if (($row['employee_uid'] ?? '') !== 'alice')
        {
            throw new RuntimeException('export json: fremder Urlaub im Export.');
        }
    }
    $first = $payload['vacations'][0];
    if (($first['id'] ?? null) !== 1 || ($first['start_date'] ?? '') !== '2026-03-02' || ($first['end_date'] ?? '') !== '2026-03-06' || ($first['status'] ?? '') !== 'approved' || ($first['note'] ?? '') !== 'Synthetische Notiz')
    {
        throw new RuntimeException('export json: stabile Feldnamen fehlen.');
    }

    // 3) CSV-Export: Header + escaping.
    $response = $controller->export('csv');
    if (!$response instanceof \OCP\AppFramework\Http\DataDownloadResponse || $response->getContentType() !== 'text/csv; charset=utf-8' || !str_ends_with($response->getFilename(), '.csv'))
    {
        throw new RuntimeException('export csv: Content-Type/Dateiname falsch.');
    }
    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $response->getContent());
    rewind($handle);
    $parsed = [];
    while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false)
    {
        $parsed[] = $row;
    }
    fclose($handle);
    if ($parsed[0] !== ['id', 'employee_uid', 'start_date', 'end_date', 'status', 'note'] || count($parsed) !== 4)
    {
        throw new RuntimeException('export csv: Header/Zeilenanzahl falsch.');
    }
    if ($parsed[2][5] !== "Zeile mit \"Anführungszeichen\", Komma\nund Umbruch")
    {
        throw new RuntimeException('export csv: Escaping der Notiz falsch.');
    }
    // Formel-Neutralisierung (SEC-02): führendes = erhält ein Apostroph-Präfix; Backslash bleibt wörtlich (leeres Escape-Zeichen).
    if (!str_contains($response->getContent(), "'=SUM(A1:A2) Pfad\\Name") || !str_contains($response->getContent(), 'Pfad\\Name') || str_contains($response->getContent(), 'Pfad\\"'))
    {
        throw new RuntimeException('export csv: Formel-Neutralisierung/Backslash-Behandlung falsch.');
    }

    // 4) Ungültiges Format: 400, kein Download.
    $response = $controller->export('xml');
    if ($response->getStatus() !== 400)
    {
        throw new RuntimeException('export xml: 400 erwartet.');
    }

    echo "ApiController export tests passed\n";
}
