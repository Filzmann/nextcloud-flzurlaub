<?php

declare(strict_types=1);

namespace OCP
{
    interface IRequest
    {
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
        public const STATUS_NOT_FOUND = 404;
        public const STATUS_CONFLICT = 409;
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
namespace OCA\FlzUrlaub\Service
{
    final class VacationAccessService
    {
        public bool $allowed = true;
        public function canView(): bool
        {
            return $this->allowed;
        }
        public function visibleEmployees(): array
        {
            return [];
        }
        public function isVisibleEmployee(string $uid): bool
        {
            return $this->allowed;
        }
        public function canManageStatus(string $uid, string $status): bool
        {
            return $this->allowed;
        }
        public function currentUser(): ?object
        {
            return null;
        }
    }
    final class VacationService
    {
        public ?\Throwable $failure = null;
        public int $writes = 0;
        private function fail(): void
        {
            if ($this->failure !== null)
            {
                throw $this->failure;
            }
        }
        public function week(\DateTimeImmutable $date, array $employees): array
        {
            $this->fail();
            return ['vacations' => []];
        }
        public function year(object $team, int $year, object $access): array
        {
            $this->fail();
            return [];
        }
        public function existing(int $id): object
        {
            $this->fail();
            return new class
            {
                public function employeeUid(): string
                {
                    return 'synthetic-person';
                }
                public function status(): string
                {
                    return 'planned';
                }
            };
        }
        public function existingCovering(string $uid, string $date): ?object
        {
            $this->fail();
            return null;
        }
        public function save(array $payload, ?int $id, string $actor): int
        {
            $this->fail();
            $this->writes++;
            return 1;
        }
        public function delete(int $id): void
        {
            $this->fail();
            $this->writes++;
        }
        public function setStatusForDate(string $uid, string $date, string $status, string $actor): int
        {
            $this->fail();
            $this->writes++;
            return 1;
        }
    }
    final class VacationTeamService
    {
        public function get(string $id): object
        {
            return new class
            {
                public function contains(string $uid): bool
                {
                    return true;
                }
            };
        }
    }
    final class IntegrationStatusService
    {
    }
    final class HolidayCalendarService
    {
        public function forYear(int $year): array
        {
            return [];
        }
    }
}
namespace
{
    use OCA\FlzUrlaub\Controller\ApiController;
    use OCA\FlzUrlaub\Service\VacationAccessService;
    use OCA\FlzUrlaub\Service\VacationService;
    use OCA\FlzUrlaub\Service\VacationTeamService;
    use OCA\FlzUrlaub\Service\IntegrationStatusService;
    use OCA\FlzUrlaub\Service\HolidayCalendarService;

    $access = new VacationAccessService();
    $vacations = new VacationService();
    $logger = new class implements Psr\Log\LoggerInterface
    {
        public array $errors = [];
        public function error(string $message, array $context = []): void
        {
            $this->errors[] = [$message, $context];
        }
    };
    $controller = new ApiController(
        new class implements OCP\IRequest
        {
        },
        $access,
        $vacations,
        new VacationTeamService(),
        new IntegrationStatusService(),
        new HolidayCalendarService(),
        $logger,
    );
    $calls = [
        'week' => static fn() => $controller->week('2026-01-01'),
        'year' => static fn() => $controller->year('team', 2026),
        'create' => static fn() => $controller->create('synthetic-person', '2026-01-01', '2026-01-02', 'planned', 'private-note'),
        'update' => static fn() => $controller->update(1, 'synthetic-person', '2026-01-01', '2026-01-02', 'planned', 'private-note'),
        'delete' => static fn() => $controller->delete(1),
        'setDayStatus' => static fn() => $controller->setDayStatus('team', 2026, 'synthetic-person', '2026-01-01', 'planned'),
    ];
    foreach ($calls as $operation => $call)
    {
        $vacations->failure = new RuntimeException('private-note synthetic-person database-secret');
        $before = $vacations->writes;
        $response = $call();
        if ($response->getStatus() !== 500 || $vacations->writes !== $before)
        {
            throw new RuntimeException($operation . ': unerwarteter Fehler wird nicht als Serverfehler ohne Mutation gemeldet.');
        }
        $entry = end($logger->errors);
        if (($entry[1]['operation'] ?? '') !== $operation || ($entry[1]['exceptionClass'] ?? '') !== RuntimeException::class || str_contains(json_encode($entry), 'private-note'))
        {
            throw new RuntimeException($operation . ': datensparsame Fehlerdiagnose fehlt.');
        }
        $vacations->failure = new InvalidArgumentException('invalid');
        $count = count($logger->errors);
        $expected = $operation === 'update' ? 404 : 400;
        if ($call()->getStatus() !== $expected || count($logger->errors) !== $count)
        {
            throw new RuntimeException($operation . ': erwarteter Eingabefehler wurde als Serverfehler behandelt.');
        }
        $vacations->failure = null;
        if ($call()->getStatus() !== 200)
        {
            throw new RuntimeException($operation . ': erlaubter Erfolg fehlt.');
        }
        $access->allowed = false;
        $before = $vacations->writes;
        if ($call()->getStatus() !== 403 || $vacations->writes !== $before)
        {
            throw new RuntimeException($operation . ': verweigerter Aufruf verändert Daten.');
        }
        $access->allowed = true;
    }
    echo "ApiController failure tests passed\n";
}
