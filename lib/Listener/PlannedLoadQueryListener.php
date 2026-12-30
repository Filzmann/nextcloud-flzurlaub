<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Listener;

use DateTimeImmutable;
use OCA\FlzUrlaub\Repository\VacationRepository;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Meldet Urlaub (geplant und genehmigt) als PlannedLoadInterval an
 * flz_kapazitaet (öffentlicher planned-load-V1-Vertrag), damit die
 * DPA-Absicherung um bereits geplanten Urlaub gekürzt werden kann.
 * Urlaub wird als reine Tageszahl gemeldet (days); die Umrechnung in
 * Stunden über den Urlaubstagswert (Default: Absicherung ÷ 30, optional
 * pro DPA-AS überschreibbar in flz_dpa) erfolgt im Consumer flz_kapazitaet.
 * Read-only: es werden keine Urlaubsdaten verändert; ohne ladbare
 * Vertragsklassen (flz_kapazitaet nicht installiert) bleibt der Event unbeantwortet.
 */
class PlannedLoadQueryListener implements IEventListener {
    private const SOURCE = 'flzurlaub';

    public function __construct(private VacationRepository $vacations) {}

    /**
     * Seam: Überschreibbar für Tests, um den „Provider fehlt"-Zweig zu testen.
     */
    protected function providerAvailable(): bool
    {
        return class_exists('OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadQueryEvent')
            && class_exists('OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadInterval');
    }

    public function handle(Event $event): void {
        if (!$this->providerAvailable()) return;
        if (!$event instanceof \OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent) return;

        $tz = $event->start()->getTimezone();
        $rangeStartDate = $event->start()->format('Y-m-d');
        $rangeEndDate = $event->end()->modify('-1 second')->format('Y-m-d');
        foreach ($event->employeeUids() as $uid) {
            foreach ($this->vacations->findRange($rangeStartDate, $rangeEndDate, [$uid]) as $vacation) {
                $from = max($vacation->startDate(), $rangeStartDate);
                $to = min($vacation->endDate(), $rangeEndDate);
                $days = (int)((new DateTimeImmutable($to . ' 00:00:00', $tz))->diff(new DateTimeImmutable($from . ' 00:00:00', $tz))->days) + 1;
                if ($days <= 0) continue;
                $start = new DateTimeImmutable($from . ' 00:00:00', $tz);
                $end = $start->modify('+' . $days . ' days');
                $event->add(new \OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadInterval($uid, self::SOURCE, $start, $end, 0, $days));
            }
        }
    }
}
