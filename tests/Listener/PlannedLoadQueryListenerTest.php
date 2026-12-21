<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) { class Event { public function __construct() {} } }
    interface IEventListener { public function handle(Event $event): void; }
}

namespace OCP\DB\QueryBuilder {
    interface IQueryBuilder {
        public const PARAM_STR = 2;
        public const PARAM_STR_ARRAY = 102;
        public const PARAM_INT = 1;
        public const PARAM_BOOL = 5;
    }
}

namespace OCP {
    interface IDBConnection { public function getQueryBuilder(): \OCP\DB\QueryBuilder\IQueryBuilder; }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\PlannedLoadQueryEvent;
    use OCA\FlzUrlaub\Listener\PlannedLoadQueryListener;
    use OCA\FlzUrlaub\Repository\VacationRepository;
    use OCP\DB\QueryBuilder\IQueryBuilder;
    use OCP\IDBConnection;

    /*
     * Invariante: Der Listener beantwortet PlannedLoadQueryEvent (flz_kapazitaet V1)
     * read-only mit einer PlannedLoadInterval je Urlaub im Zeitraum — Quelle
     * „flzurlaub“, Urlaub als reine Tageszahl (days, Stunden 0; die Umrechnung
     * über den Urlaubstagswert erfolgt im Consumer), auf den Abfragezeitraum
     * gekürzt. Ohne ladbare Vertragsklassen bleibt der Event unbeantwortet.
     */
    $fail = static function (string $message): void { throw new RuntimeException($message); };
    $assertSame = static function (mixed $expected, mixed $actual, string $message) use ($fail): void {
        if ($expected !== $actual) $fail($message . ' Erwartet: ' . var_export($expected, true) . '; erhalten: ' . var_export($actual, true));
    };

    $rows = [
        ['id' => 1, 'employee_uid' => 'alice', 'start_date' => '2026-11-10', 'end_date' => '2026-11-12', 'status' => 'approved', 'note' => ''],
        ['id' => 2, 'employee_uid' => 'alice', 'start_date' => '2026-11-28', 'end_date' => '2026-12-05', 'status' => 'planned', 'note' => ''],
        ['id' => 3, 'employee_uid' => 'bob', 'start_date' => '2026-11-12', 'end_date' => '2026-11-12', 'status' => 'planned', 'note' => ''],
    ];
    $result = new class($rows) {
        public array $uidFilter = [];
        public function __construct(public array $rows) {}
        public function fetchAllAssociative(): array {
            if ($this->uidFilter === []) return $this->rows;
            $filter = $this->uidFilter;
            return array_values(array_filter($this->rows, static fn(array $r): bool => in_array($r['employee_uid'], $filter, true)));
        }
        public function fetchAssociative(): array|false { return $this->rows[0] ?? false; }
    };
    $expression = new class {
        public function lte(string $f, string $p): string { return "$f <= $p"; }
        public function gte(string $f, string $p): string { return "$f >= $p"; }
        public function in(string $f, string $p): string { return "$f IN $p"; }
        public function eq(string $f, string $p): string { return "$f = $p"; }
    };
    $query = new class($expression, $result) implements IQueryBuilder {
        public function __construct(private object $expression, private object $result) {}
        public function select(string ...$fields): self { return $this; }
        public function from(string $table): self { return $this; }
        public function where(string $condition): self { return $this; }
        public function andWhere(string $condition): self { return $this; }
        public function orderBy(string $field, string $direction): self { return $this; }
        public function expr(): object { return $this->expression; }
        public function createNamedParameter(mixed $value, int $type = self::PARAM_STR): string {
            if (is_array($value)) $this->result->uidFilter = array_map('strval', $value);
            return ':p';
        }
        public function executeQuery(): object { return $this->result; }
    };
    $db = new class($query) implements IDBConnection {
        public function __construct(private IQueryBuilder $query) {}
        public function getQueryBuilder(): IQueryBuilder { return $this->query; }
    };
    $repository = new VacationRepository($db);

    $listener = new PlannedLoadQueryListener($repository);
    $event = new PlannedLoadQueryEvent(new DateTimeImmutable('2026-11-01T00:00:00+00:00'), new DateTimeImmutable('2026-12-01T00:00:00+00:00'), ['alice', 'bob']);
    $listener->handle($event);

    $loads = $event->loads();
    $assertSame(3, count($loads), 'Jeder Urlaub im Zeitraum muss gemeldet werden.');
    $byUid = [];
    foreach ($loads as $load) {
        $byUid[$load->employeeUid()][] = $load;
    }
    $assertSame([3, 3], array_map(static fn(PlannedLoadInterval $l): ?int => $l->days(), $byUid['alice']), 'Urlaub muss als Tageszahl gemeldet und auf den Zeitraum gekürzt werden.');
    $assertSame([0, 0], array_map(static fn(PlannedLoadInterval $l): int => $l->hoursHundredths(), $byUid['alice']), 'Urlaub wird nicht mehr als 8h-Konvention in Stunden gemeldet.');
    $assertSame('flzurlaub', $byUid['alice'][0]->source(), 'Die Quelle muss flzurlaub sein.');
    $assertSame(1, $byUid['bob'][0]->days(), 'Bob meldet nur seinen eigenen Urlaub (1 Tag).');

    // Provider fehlt (Vertragsklassen nicht ladbar): Event bleibt unbeantwortet, kein Fehler.
    $noProvider = new class($repository) extends PlannedLoadQueryListener {
        protected function providerAvailable(): bool { return false; }
    };
    $guard = new PlannedLoadQueryEvent(new DateTimeImmutable('2026-11-01T00:00:00+00:00'), new DateTimeImmutable('2026-12-01T00:00:00+00:00'), ['alice']);
    $noProvider->handle($guard);
    $assertSame([], $guard->loads(), 'Ohne ladbare Vertragsklassen darf nichts gemeldet werden.');

    echo "PlannedLoadQueryListenerTest: OK\n";
}
