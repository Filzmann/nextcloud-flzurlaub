<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Controller;

use DateTimeImmutable;
use OCA\FlzUrlaub\AppInfo\Application;
use OCA\FlzUrlaub\Exception\VacationConflictException;
use OCA\FlzUrlaub\Exception\VacationOverlapException;
use OCA\FlzUrlaub\Permission\VacationCapabilityService;
use OCA\FlzUrlaub\Service\IntegrationStatusService;
use OCA\FlzUrlaub\Service\HolidayCalendarService;
use OCA\FlzUrlaub\Service\VacationAccessService;
use OCA\FlzUrlaub\Service\VacationService;
use OCA\FlzUrlaub\Service\VacationTeamService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IL10N;
use Psr\Log\LoggerInterface;

/**
 * Zweck: Stellt die Urlaubsplanung als schlanke JSON-API bereit.
 * Zusammenspiel: Controller -> VacationAccessService -> VacationService/VacationTeamService.
 * Vertrag: Jeder Schreibpfad prüft Sichtbarkeit und Statusrecht serverseitig; nur lesende Pfade sind CSRF-frei.
 */
final class ApiController extends Controller
{
    private VacationCapabilityService $capabilities;

    public function __construct(
        IRequest $request,
        private VacationAccessService $access,
        private VacationService $vacations,
        private VacationTeamService $teams,
        private IntegrationStatusService $integrations,
        private HolidayCalendarService $holidays,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null,
        ?VacationCapabilityService $capabilities = null,
    ) {
        parent::__construct(Application::APP_ID, $request);
        $this->capabilities = $capabilities ?? new VacationCapabilityService($access);
    }
    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }


    #[NoAdminRequired, NoCSRFRequired]
    public function week(string $start): JSONResponse
    {
        if (!$this->capabilities->canView())
        {
            return $this->denied();
        }

        try
        {
            $data = $this->vacations->week(new DateTimeImmutable($start), $this->access->visibleEmployees());
            $data['vacations'] = array_map(
                fn(array $vacation): array => $vacation + [
                    'canManage' => $this->capabilities->canWrite($vacation['employeeUid'], $vacation['status']),
                    'canDelete' => $this->capabilities->canDelete($vacation['employeeUid'], $vacation['status']),
                ],
                $data['vacations'],
            );
            return new JSONResponse($data);
        }
        catch (\InvalidArgumentException|\DateMalformedStringException)
        {
            return new JSONResponse(['error' => $this->t('Die Urlaubswoche konnte nicht geladen werden.')], Http::STATUS_BAD_REQUEST);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, 'week', 'Die Urlaubswoche konnte nicht geladen werden.');
        }
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function teams(): JSONResponse {
        if (!$this->capabilities->canView()) return $this->denied();

        return new JSONResponse([
            'teams' => array_map(static fn($team): array => $team->toArray(), $this->teams->all()),
            'currentUser' => ['uid' => $this->access->currentUser()?->getUID() ?? ''],
            'integrations' => [
                'calendarConflictCheck' => $this->integrations->calendarConflictCheck(),
            ],
        ]);
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function year(string $teamId, int $year): JSONResponse
    {
        if (!$this->capabilities->canView())
        {
            return $this->denied();
        }

        $team = $this->teams->get($teamId);
        if ($team === null)
        {
            return new JSONResponse(['error' => $this->t('Team nicht gefunden.')], Http::STATUS_NOT_FOUND);
        }

        try
        {
            $data = $this->vacations->year($team, $year, $this->access);
            $data['holidays'] = $this->holidays->forYear($year);
            return new JSONResponse($data);
        }
        catch (\InvalidArgumentException)
        {
            return new JSONResponse(['error' => $this->t('Das Urlaubsjahr konnte nicht geladen werden.')], Http::STATUS_BAD_REQUEST);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, 'year', 'Das Urlaubsjahr konnte nicht geladen werden.');
        }
    }

    /**
     * Exportiert alle Urlaube des angemeldeten Kontos maschinenlesbar (Art. 20 DSGVO / EU Data Act).
     * Read-only GET; serverseitig auf die eigenen Daten des Subjects beschränkt (deny by default).
     */
    #[NoAdminRequired, NoCSRFRequired]
    public function export(string $format): DataDownloadResponse|JSONResponse
    {
        if (!$this->capabilities->canView())
        {
            return $this->denied();
        }
        $actor = $this->access->currentUser();
        if ($actor === null)
        {
            return $this->denied();
        }

        try
        {
            $export = $this->vacations->export($actor->getUID(), $format);
            return new DataDownloadResponse($export['content'], $export['filename'], $export['content_type']);
        }
        catch (\InvalidArgumentException)
        {
            return new JSONResponse(['error' => $this->t('Ungültiges Exportformat.')], Http::STATUS_BAD_REQUEST);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, 'export', 'Der Export konnte nicht erstellt werden.');
        }
    }

    #[NoAdminRequired]
    public function create(string $employeeUid, string $startDate, string $endDate, string $status, string $note = ''): JSONResponse {
        return $this->save(null, compact('employeeUid', 'startDate', 'endDate', 'status', 'note'));
    }

    #[NoAdminRequired]
    public function update(int $id, string $employeeUid, string $startDate, string $endDate, string $status, string $note = ''): JSONResponse
    {
        try
        {
            $existing = $this->vacations->existing($id);
        }
        catch (\InvalidArgumentException)
        {
            return new JSONResponse(['error' => $this->t('Nicht gefunden.')], Http::STATUS_NOT_FOUND);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, 'update', 'Nicht gefunden.');
        }
        if (
            !$this->capabilities->canReadEmployee($existing->employeeUid())
            || !$this->capabilities->canReadEmployee($employeeUid)
            || !$this->capabilities->canWrite($existing->employeeUid(), $existing->status())
            || !$this->capabilities->canWrite($employeeUid, $status)
        )
        {
            return $this->denied();
        }
        return $this->save($id, compact('employeeUid', 'startDate', 'endDate', 'status', 'note'));
    }

    #[NoAdminRequired]
    public function delete(int $id): JSONResponse
    {
        try
        {
            $vacation = $this->vacations->existing($id);
            if (
                !$this->capabilities->canReadEmployee($vacation->employeeUid())
                || !$this->capabilities->canDelete($vacation->employeeUid(), $vacation->status())
            )
            {
                return $this->denied();
            }
            $this->vacations->delete($id);
            return new JSONResponse(['deleted' => true]);
        }
        catch (\InvalidArgumentException)
        {
            return new JSONResponse(['error' => $this->t('Der Urlaub konnte nicht gelöscht werden.')], Http::STATUS_BAD_REQUEST);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, 'delete', 'Der Urlaub konnte nicht gelöscht werden.');
        }
    }

    #[NoAdminRequired]
    public function setDayStatus(string $teamId, int $year, string $employeeUid, string $date, string $status): JSONResponse
    {
        $team = $this->teams->get($teamId);
        if (
            $team === null
            || !$team->contains($employeeUid)
            || !preg_match('/^' . preg_quote((string)$year, '/') . '-\d{2}-\d{2}$/', $date)
        )
        {
            return $this->denied();
        }

        if (!$this->capabilities->canWrite($employeeUid, $status))
        {
            return $this->denied();
        }

        try
        {
            $existing = $this->vacations->existingCovering($employeeUid, $date);
            if ($existing !== null && !$this->capabilities->canWrite($employeeUid, $existing->status()))
            {
                return $this->denied();
            }
            return new JSONResponse([
                'id' => $this->vacations->setStatusForDate(
                    $employeeUid,
                    $date,
                    $status,
                    $this->access->currentUser()?->getUID() ?? '',
                ),
            ]);
        }
        catch (VacationConflictException $error)
        {
            return new JSONResponse(['error' => $this->t($error->getMessage()), 'conflicts' => $error->conflicts()], Http::STATUS_CONFLICT);
        }
        catch (VacationOverlapException $error)
        {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_CONFLICT);
        }
        catch (\InvalidArgumentException)
        {
            return new JSONResponse(['error' => $this->t('Der Urlaubsstatus konnte nicht gespeichert werden.')], Http::STATUS_BAD_REQUEST);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, 'setDayStatus', 'Der Urlaubsstatus konnte nicht gespeichert werden.');
        }
    }

    private function save(?int $id, array $payload): JSONResponse
    {
        if (
            !$this->capabilities->canReadEmployee($payload['employeeUid'])
            || !$this->capabilities->canWrite($payload['employeeUid'], $payload['status'])
        )
        {
            return $this->denied();
        }

        try
        {
            return new JSONResponse([
                'id' => $this->vacations->save($payload, $id, $this->access->currentUser()?->getUID() ?? ''),
            ]);
        }
        catch (VacationConflictException $error)
        {
            return new JSONResponse(['error' => $this->t($error->getMessage()), 'conflicts' => $error->conflicts()], Http::STATUS_CONFLICT);
        }
        catch (VacationOverlapException $error)
        {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_CONFLICT);
        }
        catch (\InvalidArgumentException)
        {
            return new JSONResponse(['error' => $this->t('Der Urlaub ist ungültig.')], Http::STATUS_BAD_REQUEST);
        }
        catch (\Throwable $error)
        {
            return $this->unexpected($error, $id === null ? 'create' : 'update', 'Der Urlaub ist ungültig.');
        }
    }

    private function unexpected(\Throwable $error, string $operation, string $message): JSONResponse
    {
        // Exception messages can contain notes or database values; log only the failure type.
        $this->logger->error('Urlaubsoperation ist fehlgeschlagen.', [
            'operation' => $operation,
            'exceptionClass' => $error::class,
        ]);
        return new JSONResponse(['error' => $this->t($message)], Http::STATUS_INTERNAL_SERVER_ERROR);
    }

    private function denied(): JSONResponse {
        return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
    }
}
