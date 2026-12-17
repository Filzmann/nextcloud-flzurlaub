<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IGroup {
        public function getGID();
        public function getUsers();
    }
    interface IUser {
        public function getUID();
        public function getDisplayName();
    }
    interface IGroupManager {
        public function get($gid);
        public function getUserGroupIds($user);
        public function isAdmin($uid);
        public function search($search);
    }
}

namespace OCA\FlzUrlaub\Service {
    // Test-Doubles: nur die vom Teamkatalog konsumierte Fläche des AccessService.
    final class VacationAccessService {
        public ?object $user = null;
        public array $employees = [];
        public array $userGroups = [];
        public bool $fullAdmin = false;
        public function currentUser(): ?object { return $this->user; }
        public function visibleEmployees(): array { return $this->employees; }
        public function currentUserGroups(): array { return $this->userGroups; }
        public function hasFullAdminAccess(): bool { return $this->fullAdmin; }
    }
    final class VacationViewDefinitionService {
        public array $views = [];
        public function all(): array { return $this->views; }
    }
}

namespace {

    use OCA\FlzUrlaub\Model\VacationTeam;
    use OCA\FlzUrlaub\Service\VacationAccessService;
    use OCA\FlzUrlaub\Service\VacationTeamService;
    use OCA\FlzUrlaub\Service\VacationViewDefinitionService;
    use OCA\FlzUrlaub\Service\VacationVisibilityPolicy;
    use OCA\FlzUrlaub\Service\VacationVisibilitySettings;
    use OCA\FlzUrlaub\Tests\Support\FixedOrganizationGateway;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;

    $makeUser = static fn(string $uid, string $name): IUser => new class($uid, $name) implements IUser {
        public function __construct(private string $uid, private string $name) {}
        public function getUID(): string { return $this->uid; }
        public function getDisplayName(): string { return $this->name; }
    };

    $users = [
        'as-a' => $makeUser('as-a', 'Assistenz A'),
        'as-b' => $makeUser('as-b', 'Assistenz B'),
        'eb-a' => $makeUser('eb-a', 'EB A Nordost'),
        'eb-b' => $makeUser('eb-b', 'EB B Süd'),
        'eb-w' => $makeUser('eb-w', 'EB West'),
        'bo-no' => $makeUser('bo-no', 'BO Nordost'),
        'bo-sued' => $makeUser('bo-sued', 'BO Süd'),
        'bl-now' => $makeUser('bl-now', 'BL Nordost West'),
        'gf' => $makeUser('gf', 'GF-AS'),
        'pfk' => $makeUser('pfk', 'PFK'),
    ];
    $memberships = [
        'as-a' => ['ASN-A'],
        'as-b' => ['ASN-B'],
        'eb-a' => ['EB', 'Bereich-Nordost', 'ASN-A'],
        'eb-b' => ['EB', 'Bereich-Sued', 'ASN-B'],
        'eb-w' => ['EB', 'Bereich-West'],
        'bo-no' => ['Buero', 'Bereich-Nordost'],
        'bo-sued' => ['Buero', 'Bereich-Sued'],
        'bl-now' => ['BL', 'Buero', 'Bereich-Nordost', 'Bereich-West'],
        'gf' => ['GF-AS'],
        'pfk' => ['PFK'],
    ];

    $groups = new class($users, $memberships) implements IGroupManager {
        public function __construct(private array $users, private array $memberships) {}
        public function get($gid): ?IGroup { return $this->search((string)$gid)[0] ?? null; }
        public function getUserGroupIds($user): array { return $this->memberships[$user->getUID()] ?? []; }
        public function isAdmin($uid): bool { return false; }
        public function search($search): array {
            $result = [];
            foreach ($this->memberships as $uid => $gids) {
                foreach ($gids as $gid) {
                    if (!str_starts_with((string)$gid, (string)$search)) continue;
                    $result[(string)$gid] ??= new class((string)$gid, $this->users, $this->memberships) implements IGroup {
                        public function __construct(private string $gid, private array $users, private array $memberships) {}
                        public function getGID() { return $this->gid; }
                        public function getUsers(): array {
                            $members = [];
                            foreach ($this->memberships as $uid => $gids) {
                                if (in_array($this->gid, $gids, true)) $members[] = $this->users[$uid];
                            }
                            return $members;
                        }
                    };
                }
            }
            return array_values($result);
        }
    };

    $employees = [];
    foreach ($users as $uid => $user) {
        $gids = $memberships[$uid];
        $employees[] = [
            'uid' => $uid,
            'displayName' => $user->getDisplayName(),
            'roles' => array_values(array_intersect(['GF-AS', 'PDL', 'EB', 'BL', 'StvBL', 'Buero', 'PFK'], $gids)),
            'areas' => array_values(array_intersect(['Bereich-Nordost', 'Bereich-West', 'Bereich-Sued'], $gids)),
            'canManage' => false,
            'canApprove' => false,
        ];
    }

    $views = new VacationViewDefinitionService();
    $views->views = [
        ['id' => 'office-northeast', 'code' => 'office-northeast', 'displayName' => 'Büro Nordost', 'category' => 'organization', 'sortOrder' => 10, 'areas' => ['Bereich-Nordost'], 'roles' => ['Buero', 'BL', 'StvBL']],
        ['id' => 'office-west', 'code' => 'office-west', 'displayName' => 'Büro West', 'category' => 'organization', 'sortOrder' => 20, 'areas' => ['Bereich-West'], 'roles' => ['Buero', 'BL', 'StvBL']],
        ['id' => 'office-south', 'code' => 'office-south', 'displayName' => 'Büro Süd', 'category' => 'organization', 'sortOrder' => 30, 'areas' => ['Bereich-Sued'], 'roles' => ['Buero', 'BL', 'StvBL']],
        ['id' => 'eb-northeast', 'code' => 'eb-northeast', 'displayName' => 'EB – Nordost', 'category' => 'organization', 'sortOrder' => 40, 'areas' => ['Bereich-Nordost'], 'roles' => ['EB']],
        ['id' => 'eb-west', 'code' => 'eb-west', 'displayName' => 'EB – West', 'category' => 'organization', 'sortOrder' => 41, 'areas' => ['Bereich-West'], 'roles' => ['EB']],
        ['id' => 'eb-south', 'code' => 'eb-south', 'displayName' => 'EB – Süd', 'category' => 'organization', 'sortOrder' => 42, 'areas' => ['Bereich-Sued'], 'roles' => ['EB']],
        ['id' => 'pfk', 'code' => 'pfk', 'displayName' => 'Pflegefachkräfte', 'category' => 'organization', 'sortOrder' => 50, 'areas' => [], 'roles' => ['StvPDL', 'Bueroorganisation-Pflege', 'PFK']],
        ['id' => 'staff', 'code' => 'staff', 'displayName' => 'Geschäftsführung, Leitungen und Stabsstellen', 'category' => 'organization', 'sortOrder' => 60, 'areas' => [], 'roles' => ['GF-AS', 'PDL', 'Stab-HR', 'Stab-QMB', 'GF-Digi', 'AsdGF-Digi', 'Leitung-Finanzen-Lohn', 'Finanzen', 'Lohn', 'IT', 'Sekretariat']],
    ];

    $access = new VacationAccessService();
    $access->employees = $employees;
    $organization = FixedOrganizationGateway::defaults();
    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $visibilitySettings = new VacationVisibilitySettings($config);
    $visibility = new VacationVisibilityPolicy($organization, $groups, $visibilitySettings);
    $teamService = new VacationTeamService($groups, $access, $views, $visibility, $visibilitySettings, $organization);

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };
    $teamIds = static fn(string $uid): array => array_map(
        static fn(VacationTeam $team): string => $team->id(),
        (static function () use ($teamService, $access, $memberships, $uid): array {
            $access->user = null;
            foreach ($GLOBALS['users'] ?? [] as $candidate => $user) {
                if ($candidate === $uid) $access->user = $user;
            }
            $access->userGroups = $memberships[$uid];
            return $teamService->all();
        })(),
    );

    // AS sieht nur das eigene ASN-Team.
    $assert($teamIds('as-a') === ['asn-A'], 'AS sieht fremde Teams: ' . json_encode($teamIds('as-a')));
    // BO sieht nur die Büro-Ansicht des eigenen Bereichs.
    $assert($teamIds('bo-no') === ['office-northeast'], 'BO sieht nicht nur die eigene Büro-Ansicht: ' . json_encode($teamIds('bo-no')));
    // EB sieht das eigene ASN-Team und die EB-Ansicht des eigenen Büros.
    $assert($teamIds('eb-a') === ['asn-A', 'eb-northeast'], 'EB sieht nicht genau ASN-Team + EB-Ansicht: ' . json_encode($teamIds('eb-a')));
    // Büroleitung sieht alle Teams des eigenen Büros: Büro-Ansichten, EB-Ansichten und ASN-Teams deren EB im Büro ist.
    $assert($teamIds('bl-now') === ['asn-A', 'office-northeast', 'office-west', 'eb-northeast', 'eb-west'], 'BL sieht nicht alle Teams des eigenen Büros: ' . json_encode($teamIds('bl-now')));
    // Rollenbasierte Fachgruppen-Ansichten bleiben rollenbasiert.
    $assert($teamIds('gf') === ['staff'], 'GF sieht nicht nur die Stab-Ansicht: ' . json_encode($teamIds('gf')));
    $assert($teamIds('pfk') === ['pfk'], 'PFK sieht nicht nur die Pflege-Ansicht: ' . json_encode($teamIds('pfk')));

    // Negative: fremde Teams sind serverseitig nicht abrufbar.
    $access->user = $users['bo-no'];
    $access->userGroups = $memberships['bo-no'];
    $assert($teamService->get('office-south') === null, 'BO kann fremde Büro-Ansicht abrufen.');
    $assert($teamService->get('asn-B') === null, 'BO kann fremdes ASN-Team abrufen.');
    $assert($teamService->get('eb-west') === null, 'BO kann fremde EB-Ansicht abrufen.');

    // Konfigurierbar: Modus "organization" zeigt wieder alle Teams (alte Org-Sicht).
    $visibilitySettings->save(['teamMode' => 'organization', 'officeLeadAllOfficeTeams' => true]);
    $access->user = $users['as-a'];
    $access->userGroups = $memberships['as-a'];
    $orgModeIds = array_map(static fn(VacationTeam $team): string => $team->id(), $teamService->all());
    $assert(in_array('office-south', $orgModeIds, true) && in_array('asn-B', $orgModeIds, true) && in_array('staff', $orgModeIds, true), 'Modus "organization" zeigt nicht alle Teams: ' . json_encode($orgModeIds));
    $visibilitySettings->save(['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true]);
    $assert($teamIds('as-a') === ['asn-A'], 'Zurück auf "own" wird nicht gefiltert.');

    // Konfigurierbar: BL-Flag aus -> Büroleitung sieht keine fremden ASN-Teams und EB-Ansichten des Büros mehr.
    $visibilitySettings->save(['teamMode' => 'own', 'officeLeadAllOfficeTeams' => false]);
    $assert($teamIds('bl-now') === ['office-northeast', 'office-west'], 'Deaktiviertes BL-Flag entfernt Büro-Teams der BL nicht: ' . json_encode($teamIds('bl-now')));
    $visibilitySettings->save(['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true]);
    $assert($teamIds('bl-now') === ['asn-A', 'office-northeast', 'office-west', 'eb-northeast', 'eb-west'], 'Wieder aktiviertes BL-Flag fehlt in der BL-Sicht.');

    // Aktive app-lokale Admin-Freigabe zeigt weiterhin alle Teams.
    $access->user = $users['gf'];
    $access->userGroups = $memberships['gf'];
    $access->fullAdmin = true;
    $allIds = array_map(static fn(VacationTeam $team): string => $team->id(), $teamService->all());
    $assert(in_array('asn-A', $allIds, true) && in_array('asn-B', $allIds, true) && in_array('office-south', $allIds, true) && in_array('eb-south', $allIds, true), 'Admin-Freigabe sieht nicht alle Teams: ' . json_encode($allIds));
    $access->fullAdmin = false;

    echo "VacationTeamServiceTest: OK\n";
}
