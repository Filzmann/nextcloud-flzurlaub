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

namespace {

use OCA\FlzUrlaub\Service\VacationVisibilityPolicy;
use OCA\FlzUrlaub\Service\VacationVisibilitySettings;
use OCA\FlzUrlaub\Tests\Support\FixedOrganizationGateway;
use OCP\IGroup;
use OCP\IGroupManager;
use OCP\IUser;

$makeUser = static fn(string $uid): IUser => new class($uid) implements IUser {
    public function __construct(private string $uid) {}
    public function getUID(): string { return $this->uid; }
    public function getDisplayName(): string { return $this->uid; }
};
$teamMembers = [
    'ASN-TeamA' => ['eb-a', 'as-a'],
    'ASN-TeamB' => ['eb-b', 'as-b'],
];
$memberships = [
    'eb-a' => ['EB', 'Bereich-West', 'ASN-TeamA'],
    'as-a' => ['ASN-TeamA'],
    'eb-b' => ['EB', 'Bereich-Sued', 'ASN-TeamB'],
    'as-b' => ['ASN-TeamB'],
];
$groups = new class($teamMembers, $memberships, $makeUser) implements IGroupManager {
    public function __construct(private array $teamMembers, private array $memberships, private \Closure $makeUser) {}
    public function get($gid): ?IGroup {
        if (!isset($this->teamMembers[(string)$gid])) return null;
        $gid = (string)$gid;
        $members = $this->teamMembers[$gid];
        $makeUser = $this->makeUser;
        return new class($gid, $members, $makeUser) implements IGroup {
            public function __construct(private string $gid, private array $members, private \Closure $makeUser) {}
            public function getGID() { return $this->gid; }
            public function getUsers(): array { return array_map($this->makeUser, $this->members); }
        };
    }
    public function getUserGroupIds($user): array { return $this->memberships[$user->getUID()] ?? []; }
    public function isAdmin($uid): bool { return false; }
    public function search($search): array { return []; }
};

$config = new class implements \OCP\IAppConfig {
    public array $values = [];
    public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
    public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
};
$visibilitySettings = new VacationVisibilitySettings($config);
$policy = new VacationVisibilityPolicy(FixedOrganizationGateway::defaults(), $groups, $visibilitySettings);
$canView = static fn(string $actor, bool $admin, array $actorGroups, string $target, array $targetGroups): bool => $policy->canView($actor, $admin, $actorGroups, $target, $targetGroups);

if (!$canView('admin', true, [], 'west', ['Buero', 'Bereich-West'])) throw new RuntimeException('Admin-Gesamtsicht fehlt.');
if ($canView('extern', false, [], 'extern', [])) throw new RuntimeException('Konto ohne FLZ-Mitgliedschaft erhält eine Selbstsicht.');
if (!$canView('no', false, ['Buero', 'Bereich-Nordost'], 'no-peer', ['Buero', 'Bereich-Nordost'])) throw new RuntimeException('Gemeinsame Büroansicht wird nicht erkannt.');
if (!$canView('no', false, ['Buero', 'Bereich-Nordost'], 'west', ['Buero', 'Bereich-West'])) throw new RuntimeException('Organigramm-Mitglied sieht die umschaltbare fremde Büroansicht nicht.');
if (!$canView('bl-now', false, ['BL', 'Bereich-Nordost', 'Bereich-West'], 'west', ['Buero', 'Bereich-West'])) throw new RuntimeException('Unterstelltes Büro West fehlt für BL NOW.');
if (!$canView('pdl', false, ['PDL'], 'pfk', ['PFK'])) throw new RuntimeException('Unterstellte Pflegefachkraft fehlt für PDL.');
if (!$canView('stv-pdl', false, ['StvPDL'], 'pfk', ['PFK'])) throw new RuntimeException('Unterstellte Pflegefachkraft fehlt für Stv. PDL.');
if (!$canView('stv-pdl', false, ['StvPDL'], 'pflegebuero', ['Bueroorganisation-Pflege'])) throw new RuntimeException('Büroorganisation Pflege fehlt für Stv. PDL.');
if (!$canView('gf-digi', false, ['GF-Digi'], 'fuhrpark', ['Fahrzeugverwaltung'])) throw new RuntimeException('Fahrzeugverwaltung fehlt für GF-Digi.');
if (!$canView('sekretariat', false, ['Sekretariat'], 'empfang', ['Empfang'])) throw new RuntimeException('Empfang fehlt für Sekretariat.');
if (!$canView('pfk', false, ['PFK'], 'pdl', ['PDL'])) throw new RuntimeException('Organigramm-Mitglied sieht die umschaltbare Leitungsansicht nicht.');
if (!$canView('pfk-a', false, ['PFK'], 'pfk-b', ['PFK'])) throw new RuntimeException('Gemeinsame PFK-Ansicht wird nicht erkannt.');
if (!$canView('assi', false, ['ASN-TeamA'], 'eb', ['ASN-TeamA', 'EB'])) throw new RuntimeException('Gemeinsames Assistenzteam wird nicht erkannt.');
if ($canView('assi', false, ['ASN-TeamA'], 'fremd', ['ASN-TeamB'])) throw new RuntimeException('Fremdes Assistenzteam ist sichtbar.');

// Büroleitung liest die ASN-Teams des eigenen Büros samt AS-Mitgliedern (zuständige EB im selben Bereich).
if (!$canView('bl-west', false, ['BL', 'Bereich-West'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('BL sieht AS des ASN-Teams mit EB im eigenen Büro nicht.');
if (!$canView('stvbl-west', false, ['StvBL', 'Bereich-West'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('Stv. BL sieht AS des ASN-Teams mit EB im eigenen Büro nicht.');
if ($canView('bl-sued', false, ['BL', 'Bereich-Sued'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('BL sieht AS eines ASN-Teams eines fremden Büros.');
if ($canView('bo-west', false, ['Buero', 'Bereich-West'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('BO sieht AS eines fremden ASN-Teams.');
if ($canView('gf', false, ['GF-AS'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('Stab sieht AS eines fremden ASN-Teams.');
if (!$canView('bl-west', false, ['BL', 'Bereich-West'], 'eb-a', ['EB', 'Bereich-West', 'ASN-TeamA'])) throw new RuntimeException('BL sieht EB des eigenen Büros nicht.');

// Konfigurierbar: BL-Flag aus -> BL sieht AS des Büro-ASN-Teams nicht mehr.
$visibilitySettings->save(['teamMode' => 'own', 'officeLeadAllOfficeTeams' => false]);
if ($canView('bl-west', false, ['BL', 'Bereich-West'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('Deaktiviertes BL-Flag lässt BL weiterhin AS des Büro-ASN-Teams sehen.');
$visibilitySettings->save(['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true]);
if (!$canView('bl-west', false, ['BL', 'Bereich-West'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('Wieder aktiviertes BL-Flag sperrt die AS-Sicht der BL.');
// Konfigurierbar: Modus "organization" -> alte Org-Sicht ohne BL-ASN-Sonderregel.
$visibilitySettings->save(['teamMode' => 'organization', 'officeLeadAllOfficeTeams' => true]);
if ($canView('bl-west', false, ['BL', 'Bereich-West'], 'as-a', ['ASN-TeamA'])) throw new RuntimeException('Modus "organization" darf die BL-ASN-Sonderregel nicht aktivieren.');
$visibilitySettings->save(['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true]);

echo "VacationVisibilityPolicyTest: OK\n";
}
