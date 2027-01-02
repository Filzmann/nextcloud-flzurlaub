<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IGroup {
        public function getGID(): string;
        public function inGroup(IUser $user): bool;
        public function getUsers(): array;
        public function searchUsers(string $search = '', ?int $limit = null, ?int $offset = null): array;
    }
    interface IGroupManager {
        public function get(string $gid): ?IGroup;
        public function isAdmin(string $uid): bool;
        public function getUserGroupIds(IUser $user): array;
        public function search(string $search, ?int $limit = null, ?int $offset = null): array;
    }
    interface IUser {
        public function getUID(): string;
        public function getDisplayName(): string;
        public function isEnabled(): bool;
    }
    interface IUserManager {
        public function get(string $uid): ?IUser;
        public function userExists(string $uid): bool;
        public function search(string $pattern): array;
    }
    interface IUserSession {
        public function getUser(): ?IUser;
    }
}

namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    interface PermissionProvider { public function descriptor(): PermissionProviderDescriptor; public function collect(): PermissionProviderResult; }
    final class PermissionProviderDescriptor { public function __construct(...$args) {} }
    final class PermissionProviderResult { public function __construct(public array $rules, public bool $complete = true, public array $warnings = []) {} }
    interface PermissionChangeHandler {
        public function descriptor(): PermissionChangeHandlerDescriptor;
        public function supports(string $objectType, string $object, string $appId): bool;
        public function grant(string $object, string $appId, string $group): array;
        public function revoke(string $object, string $appId, string $group): array;
    }
    interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
        public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
        public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
    }
    final class PermissionChangeHandlerDescriptor {
        public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
        public function appId(): string { return $this->appId; }
        public function capabilities(): array { return $this->capabilities; }
    }
    final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
        public array $registered = [];
        public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
        public function handlers(): array { return $this->registered; }
    }
    final class PermissionCondition {
        private function __construct(public string $operator, public ?string $groupId = null, public array $children = []) {}
        public static function group(string $id): self { return new self('group', $id); }
        public static function all(array $c): self { return new self('all', null, $c); }
        public static function any(array $c): self { return new self('any', null, $c); }
        public static function self(): self { return new self('self'); }
        public static function authenticated(): self { return new self('authenticated'); }
        public static function nextcloudAdmin(): self { return new self('nextcloud-admin'); }
        public static function temporaryAppAdminGrant(): self { return new self('app-admin-grant'); }
    }
    final class PermissionRule {
        public function __construct(public string $type, public string $name, public string $detail, public string $permission, public string $label, public string $effect, public string $scope, public PermissionCondition $condition, public string $source, public string $confidence) {}
    }
}

namespace OCA\FlzUrlaub\AppInfo {
    final class Application { public const APP_ID = 'flzurlaub'; }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCA\FlzUrlaub\Permission\VacationCapability;
    use OCA\FlzUrlaub\Permission\VacationPermissionChangeHandler;
    use OCA\FlzUrlaub\Permission\VacationPermissionChangeHandlerListener;
    use OCA\FlzUrlaub\Service\OrganizationDefinitionGateway;
    use OCA\FlzUrlaub\Service\VacationAccessService;
    use OCA\FlzUrlaub\Service\VacationAuthorizationPolicy;
    use OCA\FlzUrlaub\Service\VacationPermissionOverrideService;
    use OCA\FlzUrlaub\Service\VacationSettingsService;
    use OCA\FlzUrlaub\Service\VacationVisibilityPolicy;
    use OCA\FlzUrlaub\Service\VacationVisibilitySettings;

    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $mkUser = static fn(string $uid): \OCP\IUser => new class($uid) implements \OCP\IUser {
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getDisplayName(): string { return $this->uid; }
        public function isEnabled(): bool { return true; }
    };
    $groups = new class($mkUser) implements \OCP\IGroupManager {
        public function __construct(private $mkUser) {}
        public function get(string $gid): ?\OCP\IGroup {
            return in_array($gid, ['ASN-A', 'EB', 'Leitung'], true) ? new class($gid) implements \OCP\IGroup {
                public function __construct(private string $gid) {}
                public function getGID(): string { return $this->gid; }
                public function inGroup(\OCP\IUser $user): bool { return false; }
                public function getUsers(): array { return []; }
                public function searchUsers(string $search = '', ?int $limit = null, ?int $offset = null): array { return []; }
            } : null;
        }
        public function isAdmin(string $uid): bool { return false; }
        public function getUserGroupIds(\OCP\IUser $user): array { return $user->getUID() === 'actor' ? ['Leitung'] : ($user->getUID() === 'target' ? ['ASN-A'] : []); }
        public function search(string $search, ?int $limit = null, ?int $offset = null): array { return []; }
    };
    $users = new class($mkUser) implements \OCP\IUserManager {
        public function __construct(private $mkUser) {}
        public function get(string $uid): ?\OCP\IUser { return in_array($uid, ['actor', 'target'], true) ? ($this->mkUser)($uid) : null; }
        public function userExists(string $uid): bool { return in_array($uid, ['actor', 'target'], true); }
        public function search(string $pattern): array { return []; }
    };
    $session = new class($mkUser) implements \OCP\IUserSession {
        public function __construct(private $mkUser) {}
        public function getUser(): ?\OCP\IUser { return ($this->mkUser)('actor'); }
    };
    $adminChecker = new class implements \OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker {
        public function hasActiveGrant(string $uid): bool { return false; }
    };
    $gateway = new class extends OrganizationDefinitionGateway {
        public function __construct() {}
        public function status(): string { return OrganizationDefinitionGateway::MISSING; }
        public function definition(): ?\OCA\FlzUrlaub\Service\VacationOrganizationDefinition { return null; }
    };
    $overrides = new VacationPermissionOverrideService($config, $groups);
    $visibility = new VacationVisibilityPolicy($gateway, $groups, new VacationVisibilitySettings($config));
    $authorization = new VacationAuthorizationPolicy($gateway);
    $settings = new VacationSettingsService($gateway);
    $access = new VacationAccessService($groups, $session, $users, $visibility, $authorization, $settings, $adminChecker, $gateway, $overrides);
    $handler = new VacationPermissionChangeHandler($overrides);

    // Descriptor + Supports
    if ($handler->descriptor()->appId() !== 'flzurlaub') throw new RuntimeException('Descriptor-App-ID');
    if ($handler->descriptor()->capabilities() !== ['right-change']) throw new RuntimeException('Descriptor-Capability');
    if (!$handler->supports('Urlaub', 'Alle Urlaube', 'flzurlaub')) throw new RuntimeException('supports eigene App');
    if ($handler->supports('Urlaub', 'Alle Urlaube', 'flzplaner')) throw new RuntimeException('supports fremde App abgelehnt');
    if (!$handler->supportsDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::APPROVE_PEER, 'flzurlaub')) throw new RuntimeException('supportsDetailed Peer-Genehmigung');
    foreach ([VacationCapability::MANAGE_OWN_WRITE, VacationCapability::MANAGE_ALL, VacationCapability::DEMO_INSTALL, VacationCapability::ADMIN_GRANT_MANAGE, VacationCapability::RETENTION_MANAGE, VacationCapability::VIEW_TEAM] as $ro) {
        if ($handler->supportsDetailed('Urlaub', 'x', $ro, 'flzurlaub')) throw new RuntimeException($ro . ' bleibt read-only');
    }
    if ($handler->supportsDetailed('Urlaub', 'x', 'unbekannt', 'flzurlaub')) throw new RuntimeException('unbekanntes Recht abgelehnt');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try { $handler->{$method}('Alle Urlaube', 'flzurlaub', 'Leitung'); throw new RuntimeException('Base ' . $method . ' muss DomainException werfen'); }
        catch (DomainException) {}
    }

    // grantDetailed persistiert ausschließlich den Override-Store
    $result = $handler->grantDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::APPROVE_PEER, 'flzurlaub', 'Leitung');
    if ($result !== ['before' => '[]', 'after' => '["Leitung"]']) throw new RuntimeException('grantDetailed before/after: ' . json_encode($result));
    $stored = json_decode($config->values['flzurlaub']['permission_group_overrides'], true);
    if (($stored['overrides'][VacationCapability::APPROVE_PEER] ?? null) !== ['Leitung']) throw new RuntimeException('Override nicht persistiert');

    // Runtime: Override genehmigt fremde Urlaube, Selbstgenehmigung bleibt verboten
    if (!$access->canApprove('target')) throw new RuntimeException('Override muss canApprove für fremde Person erlauben');
    if ($access->canApprove('actor')) throw new RuntimeException('Selbstgenehmigung darf auch mit Override nicht erlaubt sein');

    // Runtime: ohne Override bleibt canApprove verweigert (Standalone fail-closed)
    $result = $handler->revokeDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::APPROVE_PEER, 'flzurlaub', 'Leitung');
    if ($result !== ['before' => '["Leitung"]', 'after' => '[]']) throw new RuntimeException('revokeDetailed before/after');
    if ($access->canApprove('target')) throw new RuntimeException('Nach Revoke muss canApprove wieder verweigert sein');

    // unbekannte Capability / Gruppe -> InvalidArgumentException ohne Schreibzugriff
    $snapshot = $config->values;
    try { $handler->grantDetailed('Urlaub', 'x', 'unbekannt', 'flzurlaub', 'Leitung'); throw new RuntimeException('unbekannte Capability muss werfen'); }
    catch (InvalidArgumentException) {}
    try { $handler->grantDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::EDIT_PEER, 'flzurlaub', 'gibts-nicht'); throw new RuntimeException('unbekannte Gruppe muss werfen'); }
    catch (InvalidArgumentException) {}
    if ($config->values !== $snapshot) throw new RuntimeException('AppConfig darf bei Fehlern nicht beschrieben werden');

    // Provider: Override-Gruppe erweitert die Zeilenbedingung alternativ
    $handler->grantDetailed('Urlaubsansicht', 'Organisationssicht', VacationCapability::VIEW_SCOPE, 'flzurlaub', 'Leitung');
    $definition = \OCA\FlzUrlaub\Tests\Support\FixedOrganizationGateway::defaults()->definition();
    $source = new class($definition) implements \OCA\FlzUrlaub\Permission\VacationPermissionSourceInterface {
        public function __construct(private $definition) {}
        public function definition(): ?\OCA\FlzUrlaub\Service\VacationOrganizationDefinition { return $this->definition; }
        public function teamGroupIds(): array { return []; }
        public function asnPeerGroup(): string { return 'ASN'; }
        public function enabledPeerEditGroups(): array { return []; }
        public function enabledPeerApprovalGroups(): array { return []; }
        public function authorizationStatus(): string { return 'VALID'; }
    };
    $provider = new \OCA\FlzUrlaub\Permission\VacationPermissionProvider($source, $overrides);
    $found = false;
    foreach ($provider->collect()->rules as $rule) {
        if ($rule->permission === VacationCapability::VIEW_SCOPE) {
            $found = true;
            $c = $rule->condition;
            $groupChildren = array_map(fn($x) => $x->groupId, array_filter($c->children ?? [], fn($x) => $x->operator === 'group'));
            if ($c->operator !== 'any' || !in_array('Leitung', $groupChildren, true)) {
                throw new RuntimeException('Provider muss Override-Gruppe alternativ in die VIEW_SCOPE-Bedingung aufnehmen');
            }
        }
    }
    if (!$found) throw new RuntimeException('VIEW_SCOPE-Zeile fehlt im Provider');

    // Listener registriert den Handler am Matrix-Event
    $event = new RegisterPermissionChangeHandlersEvent();
    (new VacationPermissionChangeHandlerListener($handler))->handle($event);
    if (($event->handlers()['flzurlaub'] ?? null) !== $handler) throw new RuntimeException('Listener-Registrierung fehlt');

    echo "Urlaub permission change handler tests passed\n";
}
