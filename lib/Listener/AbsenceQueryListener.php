<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Listener;

use DateTimeImmutable;
use OCA\FlzUrlaub\Model\Vacation;
use OCA\FlzUrlaub\Repository\VacationRepository;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/** @template-implements IEventListener<AbsenceQueryEvent> */
final class AbsenceQueryListener implements IEventListener {
    public function __construct(private VacationRepository $vacations) {}
    public function handle(Event $event): void
    {
        if (!$event instanceof \OCA\FlzOrganization\PublicApi\V1\AbsenceQueryEvent) {
            return;
        }

        // Skip if AbsenceInterval class is not available
        // Standalone-Zustand: fehlende Provider-Klassen sind gültig
        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceInterval'))
        {
            return;
        }

        $timezone = $event->start()->getTimezone();
        $startDate = $event->start()->format('Y-m-d');
        $endDate = $event->end()->setTimezone($timezone)->modify('-1 second')->format('Y-m-d');
        foreach ($this->vacations->findRange($startDate, $endDate, $event->employeeUids()) as $vacation) {
            $event->add(new \OCA\FlzOrganization\PublicApi\V1\AbsenceInterval(
                $vacation->employeeUid(),
                new DateTimeImmutable($vacation->startDate() . ' 00:00:00', $timezone),
                (new DateTimeImmutable($vacation->endDate() . ' 00:00:00', $timezone))->modify('+1 day'),
                $vacation->status() === Vacation::STATUS_APPROVED
                    ? \OCA\FlzOrganization\PublicApi\V1\AbsenceInterval::STATUS_APPROVED
                    : \OCA\FlzOrganization\PublicApi\V1\AbsenceInterval::STATUS_PLANNED
            ));
        }
    }
}
