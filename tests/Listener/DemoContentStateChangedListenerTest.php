<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (true) {
        class Event {}
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCA\FlzUrlaub\Service {
    if (true) {
        class VacationDemoPackService {
            /** @var list<bool> */
            public array $setActiveCalls = [];
            public function setActive(bool $active): void { $this->setActiveCalls[] = $active; }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzUrlaub\Listener\DemoContentStateChangedListener;
    use OCA\FlzUrlaub\Service\VacationDemoPackService;
    use OCA\FlzUrlaub\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;

    $pack = new VacationDemoPackService();
    $listener = new DemoContentStateChangedListener($pack);

    $listener->handle(new DemoContentStateChangedEvent(true));
    $listener->handle(new DemoContentStateChangedEvent(false));
    if ($pack->setActiveCalls !== [true, false]) {
        throw new RuntimeException('Der Listener muss den Event-Zustand 1:1 auf setActive() des app-eigenen Packs abbilden.');
    }

    $listener->handle(new Event());
    if (count($pack->setActiveCalls) !== 2) {
        throw new RuntimeException('Fremde Events duerfen den Demo-Content-Status nicht veraendern.');
    }

    echo 'FlzUrlaub demo content state listener tests passed' . PHP_EOL;
}
