<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use OCA\FlzUrlaub\Exception\VacationConflictException;
use OCA\FlzUrlaub\Exception\VacationOverlapException;
use OCA\FlzUrlaub\Model\Vacation;
use OCA\FlzUrlaub\Model\VacationTeam;
use OCA\FlzUrlaub\Repository\VacationRepository;
use OCP\EventDispatcher\IEventDispatcher;

/**
 * Zweck: Orchestriert Wochen- und Jahresabfragen sowie validierte Urlaubspersistenz.
 * Zusammenspiel: ApiController -> VacationService -> VacationRepository; freigegebene Urlaube fragen Kalenderkonflikte per Event ab.
 * Vertrag: Urlaube derselben Person überlappen nie; genehmigte Zeiträume bleiben frei von blockierenden Kalendereinträgen.
 */
final class VacationService {
    public function __construct(private VacationRepository $vacations, private IEventDispatcher $events) {}

    public function week(DateTimeImmutable $start, array $employees): array {
        $end = $start->modify('+6 days');

        return [
            'start' => $start->format('Y-m-d'),
            'end' => $end->format('Y-m-d'),
            'employees' => $employees,
            'vacations' => array_map(
                static fn(Vacation $vacation): array => $vacation->toArray(),
                $this->vacations->findRange(
                    $start->format('Y-m-d'),
                    $end->format('Y-m-d'),
                    array_column($employees, 'uid'),
                ),
            ),
        ];
    }

    /**
     * Maschinenlesbarer Export aller Urlaube einer Person (Art. 20 DSGVO / EU Data Act).
     * Liefert ausschließlich Daten des übergebenen Subjects; Format „json“ oder „csv“.
     *
     * @return array{content: string, filename: string, content_type: string}
     */
    public function export(string $employeeUid, string $format): array
    {
        if (!in_array($format, ['json', 'csv'], true))
        {
            throw new InvalidArgumentException('Ungültiges Exportformat.');
        }
        $rows = array_map(
            static fn(Vacation $vacation): array => [
                'id' => $vacation->id(),
                'employee_uid' => $vacation->employeeUid(),
                'start_date' => $vacation->startDate(),
                'end_date' => $vacation->endDate(),
                'status' => $vacation->status(),
                'note' => $vacation->note(),
            ],
            $this->vacations->findAllByEmployeeUid($employeeUid),
        );
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if ($format === 'csv')
        {
            $handle = fopen('php://temp', 'r+');
            // Leeres Escape-Zeichen: Backslashes bleiben wörtlich; Formelpräfixe werden per csvText neutralisiert (SEC-02).
            fputcsv($handle, array_map([$this, 'csvText'], ['id', 'employee_uid', 'start_date', 'end_date', 'status', 'note']), ',', '"', '');
            foreach ($rows as $row)
            {
                fputcsv($handle, array_map([$this, 'csvText'], $row), ',', '"', '');
            }
            rewind($handle);
            $content = (string)stream_get_contents($handle);
            fclose($handle);
            return [
                'content' => $content,
                'filename' => sprintf('flzurlaub-export-%s-%s.csv', $employeeUid, $now->format('Y-m-d')),
                'content_type' => 'text/csv; charset=utf-8',
            ];
        }
        $payload = [
            'app' => 'flzurlaub',
            'format' => 'json',
            'exported_at' => $now->format('c'),
            'employee_uid' => $employeeUid,
            'count' => count($rows),
            'vacations' => $rows,
        ];
        return [
            'content' => (string)json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'filename' => sprintf('flzurlaub-export-%s-%s.json', $employeeUid, $now->format('Y-m-d')),
            'content_type' => 'application/json; charset=utf-8',
        ];
    }

    public function year(VacationTeam $team, int $year, VacationAccessService $access): array {
        if ($year < 2000 || $year > 2100) throw new InvalidArgumentException('Ungültiges Jahr.');

        $start = sprintf('%04d-01-01', $year);
        $end = sprintf('%04d-12-31', $year);
        $vacations = $this->vacations->findRange($start, $end, array_column($team->employees(), 'uid'));
        $days = [];
        for ($day = new DateTimeImmutable($start); $day->format('Y') === (string)$year; $day = $day->modify('+1 day')) {
            $days[] = [
                'date' => $day->format('Y-m-d'),
                'month' => (int)$day->format('n'),
                'dayOfMonth' => (int)$day->format('j'),
                'weekday' => (int)$day->format('N'),
            ];
        }
        $requests = array_map(
            static fn(Vacation $vacation): array => [
                'id' => $vacation->id(),
                'assistantUid' => $vacation->employeeUid(),
                'employeeUid' => $vacation->employeeUid(),
                'dateFrom' => $vacation->startDate(),
                'dateTo' => $vacation->endDate(),
                'startDate' => $vacation->startDate(),
                'endDate' => $vacation->endDate(),
                'status' => $vacation->status(),
                'note' => $vacation->note(),
            ],
            $vacations,
        );
        $rows = [];
        foreach ($team->employees() as $employee) {
            $cells = [];
            foreach ($days as $day) {
                $cells[$day['date']] = ['status' => '', 'requestId' => null];
            }
            foreach ($requests as $request) {
                if ($request['employeeUid'] !== $employee['uid']) continue;

                foreach ($cells as $date => $cell) {
                    $isInsideVacation = $date >= $request['startDate'] && $date <= $request['endDate'];
                    $wouldDowngradeApproval = $cell['status'] === 'approved' && $request['status'] !== 'approved';
                    if ($isInsideVacation && !$wouldDowngradeApproval) {
                        $cells[$date] = [
                            'status' => $request['status'],
                            'requestId' => $request['id'],
                        ];
                    }
                }
            }
            $rows[] = [
                'uid' => $employee['uid'],
                'displayName' => $employee['displayName'],
                'isSelf' => $employee['uid'] === $access->currentUser()?->getUID(),
                'canManage' => $access->canManage($employee['uid']),
                'canApprove' => $access->canApprove($employee['uid']),
                'days' => $cells,
            ];
        }

        $teamData = $team->toArray();
        $teamData['assistants'] = $rows;
        $teamData['vacationAssistants'] = $rows;
        $teamData['canCoordinate'] = count(array_filter(
            $rows,
            static fn(array $row): bool => $row['canApprove'],
        )) > 0;

        return [
            'team' => $teamData,
            'year' => $year,
            'days' => $days,
            'assistants' => $rows,
            'requests' => $requests,
            'currentUser' => ['uid' => $access->currentUser()?->getUID() ?? ''],
        ];
    }

    public function existing(int $id): Vacation {
        return $this->vacations->find($id) ?? throw new InvalidArgumentException('Urlaub nicht gefunden.');
    }

    public function existingCovering(string $employeeUid, string $date): ?Vacation {
        return $this->vacations->findCoveringDate($employeeUid, $date);
    }

    public function save(array $payload, ?int $id, string $actorUid): int {
        if ($id !== null) $payload['id'] = $id;

        $vacation = Vacation::get($payload);
        if ($this->vacations->hasOverlap($vacation->employeeUid(), $vacation->startDate(), $vacation->endDate(), $vacation->id())) {
            throw new VacationOverlapException();
        }
        if ($vacation->status() === Vacation::STATUS_APPROVED) $this->assertNoScheduleConflicts($vacation);

        return $this->vacations->save($vacation, $actorUid);
    }

    public function delete(int $id): void {
        $this->vacations->delete($id);
    }

    public function setStatusForDate(string $employeeUid, string $date, string $status, string $actorUid): int {
        $existing = $this->vacations->findCoveringDate($employeeUid, $date);
        $payload = $existing?->toArray() ?? [
            'employeeUid' => $employeeUid,
            'startDate' => $date,
            'endDate' => $date,
            'note' => '',
        ];
        $payload['status'] = $status;

        return $this->save($payload, $existing?->id(), $actorUid);
    }

    /** CSV quoting alone does not prevent spreadsheet formula interpretation. */
    private function csvText(string $value): string
    {
        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1
            ? "'" . $value
            : $value;
    }

    private function assertNoScheduleConflicts(Vacation $vacation): void {
        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($vacation->startDate() . ' 00:00:00', $utc);
        $end = (new DateTimeImmutable($vacation->endDate() . ' 00:00:00', $utc))->modify('+1 day');
        // Skip schedule conflict check if flz_organization provider is not available
        // Standalone-Zustand: Fehlender Provider ist gültig, kein Fatal
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\ScheduleConflictQueryEvent'))
        {
            return;
        }

        $event = new \OCA\FlzOrganization\PublicApi\V1\ScheduleConflictQueryEvent(
            $vacation->employeeUid(),
            $start,
            $end
        );
        $this->events->dispatchTyped($event);
        $conflicts = array_map(
            static fn($item): array => $item->toArray(),
            $event->conflicts(),
        );
        if ($conflicts !== []) {
            throw new VacationConflictException($conflicts);
        }
    }
}
