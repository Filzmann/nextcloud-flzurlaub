<?php

declare(strict_types=1);

namespace OCP {
    if (true) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
    if (true) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (true) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (true) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (true) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
}

namespace OCA\FlzUrlaub\AppInfo {
    if (true) {
        final class Application { public const APP_ID = 'flzurlaub'; }
    }
}

namespace OCA\FlzUrlaub\Repository {
    if (true) {
        /** In-Memory-Stub: nur app-eigene Urlaubsdaten, Fremd-Urlaube bleiben sichtbar. */
        class VacationRepository {
            /** @var array<string, list<array>> */
            public array $byUid = [];
            public function existsForEmployee(string $employeeUid): bool {
                return ($this->byUid[$employeeUid] ?? []) !== [];
            }
            public function save(\OCA\FlzUrlaub\Model\Vacation $vacation, string $actorUid): int {
                $this->byUid[$vacation->employeeUid()][] = $vacation->toArray() + ['createdBy' => $actorUid];
                return count($this->byUid[$vacation->employeeUid()]);
            }
            public function deleteByEmployeeUid(string $employeeUid): int {
                $count = count($this->byUid[$employeeUid] ?? []);
                unset($this->byUid[$employeeUid]);
                return $count;
            }
        }
    }
}

namespace OCA\FlzUrlaub\Service {
    if (true) {
        /** Stub mit stabilen synthetischen Demokonten. */
        class VacationDemoFixtureCatalog {
            /** @return list<array{uid:string,displayName:string,groups:list<string>}> */
            public function all(): array {
                return [
                    ['uid' => 'flz-demo-eb-no', 'displayName' => 'Enna Busch (EB Nordost)', 'groups' => ['flz-demo-grp-a']],
                    ['uid' => 'flz-demo-pfk-a', 'displayName' => 'Petra Falk (PFK)', 'groups' => ['flz-demo-grp-a']],
                    ['uid' => 'flz-demo-bl-sued', 'displayName' => 'Sofia Kern (Büro Süd, BL)', 'groups' => ['flz-demo-grp-b']],
                ];
            }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzUrlaub\Model\Vacation;
    use OCA\FlzUrlaub\Repository\VacationRepository;
    use OCA\FlzUrlaub\Service\VacationDemoFixtureCatalog;
    use OCA\FlzUrlaub\Service\VacationDemoPackService;
    use OCA\FlzUrlaub\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\FlzUrlaub\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    final class FakeUser implements IUser {
        public bool $deleted = false;
        public function __construct(public string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void {}
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeUserManager implements IUserManager {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public function get(string $userId): ?IUser {
            $user = $this->users[$userId] ?? null;
            return $user === null || $user->deleted ? null : $user;
        }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid);
            $this->users[$uid] = $user;
            return $user;
        }
    }

    final class FakeGroup implements IGroup {
        /** @var array<string, IUser> */
        public array $members = [];
        public bool $deleted = false;
        public function __construct(public string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->members[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->members[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->members[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->members); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeGroupManager implements IGroupManager {
        /** @var array<string, FakeGroup> */
        public array $groups = [];
        public function get(string $gid): ?IGroup {
            $group = $this->groups[$gid] ?? null;
            return $group === null || $group->deleted ? null : $group;
        }
        public function createGroup(string $gid): ?IGroup {
            $group = new FakeGroup($gid);
            $this->groups[$gid] = $group;
            return $group;
        }
    }

    $config = new FakeAppConfig();
    $users = new FakeUserManager();
    $groups = new FakeGroupManager();
    // Fremde Daten, die der Demo-Pack niemals anrühren darf.
    $foreignUser = $users->createUser('real-user', 'secret');
    $foreignGroup = $groups->createGroup('fremde-gruppe');
    $foreignGroup->addUser($foreignUser);

    $vacations = new VacationRepository();
    $pack = new VacationDemoPackService(
        new DemoAccountProvisioningService($users, $groups, $config),
        new VacationDemoFixtureCatalog(),
        $vacations,
        $config,
    );

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('VacationDemoPackService muss den gemeinsamen Demo-Content-Vertrag V1 implementieren.');
    }
    if ($pack->packId() !== 'flzurlaub-demo') {
        throw new RuntimeException('Die Pack-ID muss stabil "flzurlaub-demo" sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Ohne Installation darf der Demo-Content nicht aktiv gemeldet werden.');
    }

    $pack->setActive(true);
    if (!$pack->isActive() || $config->getValueBool('flzurlaub', 'demo_content_active', false) !== true) {
        throw new RuntimeException('setActive(true) muss den app-eigenen AppConfig-Status setzen.');
    }
    $pack->setActive(false);
    if ($pack->isActive()) {
        throw new RuntimeException('setActive(false) muss den app-eigenen AppConfig-Status zuruecksetzen.');
    }

    $installed = $pack->install();
    if (($installed['createdVacations'] ?? 0) !== 3) {
        throw new RuntimeException('install() muss fuer jedes Demokonto einen Demo-Urlaub anlegen.');
    }
    foreach (['flz-demo-eb-no', 'flz-demo-pfk-a', 'flz-demo-bl-sued'] as $uid) {
        if ($users->get($uid) === null) {
            throw new RuntimeException("Demokonto {$uid} fehlt nach der Installation.");
        }
        if (!$vacations->existsForEmployee($uid)) {
            throw new RuntimeException("Demo-Urlaub fuer {$uid} fehlt nach der Installation.");
        }
    }
    if (!$pack->isActive()) {
        throw new RuntimeException('Nach install() muss der Demo-Content aktiv gemeldet werden.');
    }

    // Fremder Urlaub darf vom Cleanup niemals entfernt werden.
    $vacations->save(Vacation::get([
        'employeeUid' => 'real-user',
        'startDate' => '2030-01-06',
        'endDate' => '2030-01-10',
        'status' => Vacation::STATUS_APPROVED,
        'note' => 'Reale Notiz',
    ]), 'real-user');

    $cleaned = $pack->cleanup();
    if (($cleaned['deletedVacations'] ?? -1) !== 3) {
        throw new RuntimeException('cleanup() muss genau die drei app-eigenen Demo-Urlaube entfernen.');
    }
    if (($cleaned['deletedUsers'] ?? 0) !== 3) {
        throw new RuntimeException('cleanup() muss alle drei Demokonten entfernen.');
    }
    foreach (['flz-demo-eb-no', 'flz-demo-pfk-a', 'flz-demo-bl-sued'] as $uid) {
        if ($users->get($uid) !== null || $vacations->existsForEmployee($uid)) {
            throw new RuntimeException("Demokonto/Demo-Urlaub {$uid} wurde nicht entfernt.");
        }
    }
    if ($users->get('real-user') === null || $foreignUser->deleted) {
        throw new RuntimeException('Fremde Konten duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($groups->get('fremde-gruppe') === null || $foreignGroup->deleted || !$foreignGroup->inGroup($foreignUser)) {
        throw new RuntimeException('Fremde Gruppen duerfen durch das Cleanup niemals entfernt oder geleert werden.');
    }
    if (!$vacations->existsForEmployee('real-user')) {
        throw new RuntimeException('Fremde Urlaube duerfen durch das Cleanup niemals entfernt werden.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Nach cleanup() darf der Demo-Content nicht mehr aktiv gemeldet werden.');
    }

    $again = $pack->cleanup();
    if (($again['deletedVacations'] ?? 1) !== 0 || ($again['deletedUsers'] ?? 1) !== 0) {
        throw new RuntimeException('Ein wiederholtes cleanup() muss idempotent sein und nichts weiter entfernen.');
    }
    if ($users->get('real-user') === null || $groups->get('fremde-gruppe') === null || !$vacations->existsForEmployee('real-user')) {
        throw new RuntimeException('Auch das idempotente Cleanup darf Fremddaten nicht beruehren.');
    }

    echo 'FlzUrlaub demo pack cleanup tests passed' . PHP_EOL;
}
