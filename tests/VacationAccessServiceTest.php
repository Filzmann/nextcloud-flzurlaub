<?php

declare(strict_types=1);

namespace OCP
{
    interface IL10N
    {
        public function t(string $text, array $parameters = []): string;
    }
}

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IGroupManager {
        public function get($gid);
        public function getUserGroupIds($user);
        public function isAdmin($uid);
        public function search($search);
    }
    interface IUser {
        public function getUID();
        public function getDisplayName();
    }
    interface IUserManager {
        public function get($uid);
        public function search($pattern, $limit = null, $offset = null);
    }
    interface IUserSession {
        public function getUser();
    }
}

namespace OCA\FlzUrlaub\Service {
    final class TemporaryAdminAccessChecker implements \OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker {
        public bool $active = false;
        public function hasActiveGrant(string $uid): bool { return $this->active; }
    }
    final class VacationSettingsService {
        public array $editGroups = [];
        public array $approveGroups = [];
        public function enabledPeerEditGroups(): array { return $this->editGroups; }
        public function enabledPeerApprovalGroups(): array { return $this->approveGroups; }
        public function asnPeerGroup(): string { return 'ASN-*'; }
    }
}

namespace {

    use OCA\FlzUrlaub\Service\VacationAccessService;
    use OCA\FlzUrlaub\Service\VacationAuthorizationPolicy;
    use OCA\FlzUrlaub\Service\VacationSettingsService;
    use OCA\FlzUrlaub\Service\VacationVisibilityPolicy;
    use OCA\FlzUrlaub\Service\VacationVisibilitySettings;
    use OCA\FlzUrlaub\Service\TemporaryAdminAccessChecker;
    use OCA\FlzUrlaub\Tests\Support\FixedOrganizationGateway;
    use OCP\IGroupManager;
    use OCP\IUserManager;
    use OCP\IUserSession;

    $groups = new class implements IGroupManager {
        public bool $admin = false;
        public array $memberships = [];
        public function get($gid): ?object { return null; }
        public function getUserGroupIds($user): array { return $this->memberships[$user->getUID()] ?? []; }
        public function isAdmin($uid): bool { return $this->admin; }
        public function search($search): array { return []; }
    };
    $session = new class implements IUserSession {
        public ?object $user = null;
        public function getUser(): ?object { return $this->user; }
    };
    $users = new class implements IUserManager {
        public array $users = [];
        public function get($uid): ?object { return $this->users[$uid] ?? null; }
        public function search($pattern, $limit = null, $offset = null): array { return array_values($this->users); }
    };

    $organization = FixedOrganizationGateway::defaults();
    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $visibilitySettings = new VacationVisibilitySettings($config);
    $visibility = new VacationVisibilityPolicy($organization, $groups, $visibilitySettings);
    $authorization = new VacationAuthorizationPolicy($organization);
    $settings = new VacationSettingsService();
    $adminAccess = new TemporaryAdminAccessChecker();
    $access = new VacationAccessService($groups, $session, $users, $visibility, $authorization, $settings, $adminAccess, $organization);

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };

    $assert($access->currentUser() === null, 'Anonymous sessions unexpectedly expose a user.');
    $assert($access->canView() === false, 'Anonymous sessions unexpectedly receive view access.');
    $assert($access->canManage('missing') === false, 'Anonymous sessions unexpectedly receive management access.');
    $assert($access->canApprove('missing') === false, 'Anonymous sessions unexpectedly receive approval access.');
    $assert($access->canManageStatus('missing', 'approved') === false, 'Anonymous sessions unexpectedly approve status changes.');
    $assert($access->canManageStatus('missing', 'requested') === false, 'Anonymous sessions unexpectedly manage status changes.');
    $assert($access->isVisibleEmployee('missing') === false, 'Missing employees unexpectedly become visible.');
    $assert($access->visibleEmployees() === [], 'Anonymous sessions unexpectedly receive an employee directory.');

    $actor = new class implements \OCP\IUser { public function getUID(): string { return 'admin'; } public function getDisplayName(): string { return 'Admin'; } };
    $target = new class implements \OCP\IUser { public function getUID(): string { return 'target'; } public function getDisplayName(): string { return 'Target'; } };
    $session->user = $actor; $users->users['target'] = $target; $groups->admin = true;
    $assert($access->canManage('target') === false, 'Native Administration erhält ohne app-lokale Freigabe Vollzugriff.');
    $assert($access->isVisibleEmployee('target') === false, 'Native Administration sieht ohne app-lokale Freigabe alle Urlaubsdaten.');
    $adminAccess->active = true;
    $assert($access->canManage('target') === true, 'Aktive app-lokale Freigabe erteilt keinen Vollzugriff.');
    $assert($access->isVisibleEmployee('target') === true, 'Aktive app-lokale Freigabe erteilt keine Vollsicht.');

    $groups->admin = false;
    $adminAccess->active = false;
    $groups->memberships = [
        'admin' => ['GF-AS'],
        'target' => ['Buero', 'Bereich-West'],
    ];
    $previewL10n = new class implements \OCP\IL10N
    {
        public function t(string $text, array $parameters = []): string
        {
            return $text;
        }
    };
    $grantPolicy = new class implements \OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy
    {
        public function canManageGrants(string $uid): bool
        {
            return $uid === 'admin';
        }
    };
    $preview = new \OCA\FlzUrlaub\Service\SuiteViewProvider($access, $grantPolicy, $previewL10n);
    $own = $preview($target, true);
    $assert($own['visible'] && array_column($own['sections'], 'label') === ['Filzmann Urlaubsplanung'], 'Fremdes Konto erbt keine Freigabesteuerung.');
    $assert(in_array('Eintragen', $own['sections'][0]['controls'], true), 'Eigene Planung fehlt.');
    $assert($preview($actor, true)['sections'][1]['label'] === 'Freigabesteuerung', 'Freigabesteuerung fehlt.');
    $assert($preview($target, false)['sections'] === [] && $session->getUser() === $actor, 'Menüprüfung wechselt die Sitzung oder liefert Details.');

    $assert($access->canManage('target') === false, 'Indirekte Führung erhält entgegen dem Direktheitsvertrag Bearbeitungsrecht.');
    $assert($access->canApprove('target') === false, 'Indirekte Führung erhält entgegen dem Direktheitsvertrag Genehmigungsrecht.');

    $groups->memberships['admin'] = ['BL', 'Bereich-West'];
    $assert($access->canManage('target') === true, 'Direkte Führung kann geplanten Urlaub nicht bearbeiten.');
    $assert($access->canApprove('target') === true, 'Direkte Führung kann Urlaub nicht genehmigen.');

    $groups->memberships = ['admin' => ['PFK'], 'target' => ['PFK']];
    $settings->editGroups = ['PFK'];
    $settings->approveGroups = [];
    $assert($access->canManage('target') === true, 'Peer-Bearbeitungsrecht für geplante Urlaube wird nicht angewendet.');
    $assert($access->canApprove('target') === false, 'Peer-Genehmigung ist trotz deaktiviertem Einzelrecht aktiv.');

    // Trennung Berechtigung/Rolle: Sichtbarkeits-Konfiguration ändert keine Schreib- oder Genehmigungsrechte.
    $groups->memberships = ['admin' => ['EB', 'Bereich-West', 'ASN-TeamA'], 'target' => ['Buero', 'Stab-HR', 'Bereich-West', 'ASN-TeamA']];
    $decisions = [];
    foreach ([['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true], ['teamMode' => 'own', 'officeLeadAllOfficeTeams' => false], ['teamMode' => 'organization', 'officeLeadAllOfficeTeams' => true]] as $mode) {
        $visibilitySettings->save($mode);
        $decisions[] = [$access->canManage('target'), $access->canApprove('target')];
    }
    $assert($decisions === [[true, true], [true, true], [true, true]], 'Sichtbarkeits-Konfiguration verändert Berechtigungsentscheidungen: ' . json_encode($decisions));

    // Standalone ohne Organisationsdefinition (beauftragt Simon, 04.12.2026): alle sehen alle,
    // Einschränkung erfolgt über Nextcloud-App-Gruppen. Eigene Einträge verwaltbar, fremde nicht;
    // Genehmigung ohne Hierarchie bleibt gesperrt.
    $noOrg = new FixedOrganizationGateway(null, \OCA\FlzUrlaub\Service\OrganizationDefinitionGateway::MISSING);
    $accessNoOrg = new VacationAccessService(
        $groups,
        $session,
        $users,
        new VacationVisibilityPolicy($noOrg, $groups, $visibilitySettings),
        new VacationAuthorizationPolicy($noOrg),
        $settings,
        $adminAccess,
        $noOrg,
    );
    $session->user = $actor;
    $users->users['admin'] = $actor;
    $assert($accessNoOrg->isVisibleEmployee('target') === true, 'Standalone ohne Org: fremde Person nicht sichtbar.');
    $assert(count($accessNoOrg->visibleEmployees()) === 2, 'Standalone ohne Org: Mitarbeiterverzeichnis nicht vollständig.');
    $assert($accessNoOrg->canManage('admin') === true, 'Standalone ohne Org: eigene Einträge nicht verwaltbar.');
    $assert($accessNoOrg->canManage('target') === false, 'Standalone ohne Org: fremde Einträge unerlaubt verwaltbar.');
    $assert($accessNoOrg->canApprove('target') === false, 'Standalone ohne Org: Genehmigung ohne Hierarchie erlaubt.');
    $assert($accessNoOrg->canManageStatus('admin', 'approved') === false, 'Standalone ohne Org: Selbstgenehmigung nicht gesperrt.');

    echo "VacationAccessService deny-by-default tests passed\n";
}
