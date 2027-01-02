<?php

declare(strict_types=1);

namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IUser {
        public function getUID(): string;
        public function getDisplayName(): string;
        public function isEnabled(): bool;
    }
}

namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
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

    // Gateway-Fake: zeichnet die Durchreichung auf, liefert before/after wie der org-V1-Dienst.
    $gateway = new class extends OrganizationDefinitionGateway {
        /** @var list<array{0:string,1:string,2:bool}> */
        public array $calls = [];
        public bool $available = true;
        public function __construct() {}
        public function grantPeerGroup(string $scope, string $groupId): ?array {
            return $this->record($scope, $groupId, true);
        }
        public function revokePeerGroup(string $scope, string $groupId): ?array {
            return $this->record($scope, $groupId, false);
        }
        private function record(string $scope, string $groupId, bool $grant): ?array {
            if (!$this->available) return null;
            $this->calls[] = [$scope, $groupId, $grant];
            $after = $grant ? [$groupId] : [];
            return ['before' => '[]', 'after' => (string)json_encode($after, JSON_UNESCAPED_UNICODE)];
        }
    };
    $handler = new VacationPermissionChangeHandler($gateway);

    // Descriptor + Supports
    if ($handler->descriptor()->appId() !== 'flzurlaub') throw new RuntimeException('Descriptor-App-ID');
    if ($handler->descriptor()->capabilities() !== ['right-change']) throw new RuntimeException('Descriptor-Capability');
    if (!$handler->supports('Urlaub', 'Alle Urlaube', 'flzurlaub')) throw new RuntimeException('supports eigene App');
    if ($handler->supports('Urlaub', 'Alle Urlaube', 'flzplaner')) throw new RuntimeException('supports fremde App abgelehnt');

    // Nur Peer-Zeilen sind schreibbar; hierarchie-/own-/admin-Zeilen bleiben read-only.
    foreach ([
        VacationCapability::EDIT_PEER => 'vacation.edit',
        VacationCapability::EDIT_ASN_PEER => 'vacation.edit',
        VacationCapability::APPROVE_PEER => 'vacation.approve',
        VacationCapability::APPROVE_ASN_PEER => 'vacation.approve',
    ] as $permission => $scope) {
        if (!$handler->supportsDetailed('Urlaub', 'Peer-Gruppe', $permission, 'flzurlaub')) throw new RuntimeException($permission . ' muss unterstützt sein');
    }
    foreach ([VacationCapability::MANAGE_OWN_WRITE, VacationCapability::MANAGE_ALL, VacationCapability::DEMO_INSTALL, VacationCapability::ADMIN_GRANT_MANAGE, VacationCapability::RETENTION_MANAGE, VacationCapability::VIEW_TEAM, VacationCapability::VIEW_SCOPE, VacationCapability::APPROVE_TEAM, VacationCapability::APPROVE_SUBORDINATE_EXECUTE, VacationCapability::APPROVE_SUBORDINATE_WRITE] as $ro) {
        if ($handler->supportsDetailed('Urlaub', 'x', $ro, 'flzurlaub')) throw new RuntimeException($ro . ' bleibt read-only');
    }
    if ($handler->supportsDetailed('Urlaub', 'x', 'unbekannt', 'flzurlaub')) throw new RuntimeException('unbekanntes Recht abgelehnt');

    // Base grant/revoke ohne Permission-Key -> DomainException
    foreach (['grant', 'revoke'] as $method) {
        try { $handler->{$method}('Alle Urlaube', 'flzurlaub', 'Leitung'); throw new RuntimeException('Base ' . $method . ' muss DomainException werfen'); }
        catch (DomainException) {}
    }

    // grantDetailed reicht in den kanonischen org-Scope durch (vacation.approve).
    $result = $handler->grantDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::APPROVE_PEER, 'flzurlaub', 'Leitung');
    if ($result !== ['before' => '[]', 'after' => '["Leitung"]']) throw new RuntimeException('grantDetailed before/after: ' . json_encode($result));
    if ($gateway->calls !== [['vacation.approve', 'Leitung', true]]) throw new RuntimeException('Durchreichung muss an Scope vacation.approve gehen: ' . json_encode($gateway->calls));

    // EDIT_PEER landet im Scope vacation.edit.
    $handler->grantDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::EDIT_PEER, 'flzurlaub', 'PFK');
    if ($gateway->calls[1] !== ['vacation.edit', 'PFK', true]) throw new RuntimeException('EDIT_PEER muss an Scope vacation.edit gehen');

    // revokeDetailed reicht als revoke durch.
    $handler->revokeDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::APPROVE_PEER, 'flzurlaub', 'Leitung');
    if ($gateway->calls[2] !== ['vacation.approve', 'Leitung', false]) throw new RuntimeException('revokeDetailed muss revoke durchreichen');

    // Provider ohne V1-Schreibzugriff (ältere flz_organization) -> DomainException, kein stiller No-Op.
    $gateway->available = false;
    try { $handler->grantDetailed('Urlaub', 'Peer-Gruppe', VacationCapability::APPROVE_PEER, 'flzurlaub', 'Leitung'); throw new RuntimeException('fehlender org-V1-Vertrag muss DomainException werfen'); }
    catch (DomainException) {}
    $gateway->available = true;

    // unbekannte Capability -> InvalidArgumentException ohne Durchreichung
    $callCount = count($gateway->calls);
    try { $handler->grantDetailed('Urlaub', 'x', 'unbekannt', 'flzurlaub', 'Leitung'); throw new RuntimeException('unbekannte Capability muss werfen'); }
    catch (InvalidArgumentException) {}
    if (count($gateway->calls) !== $callCount) throw new RuntimeException('Bei unbekannter Capability darf nichts durchgereicht werden');

    // Listener registriert den Handler am Matrix-Event
    $event = new RegisterPermissionChangeHandlersEvent();
    (new VacationPermissionChangeHandlerListener($handler))->handle($event);
    if (($event->handlers()['flzurlaub'] ?? null) !== $handler) throw new RuntimeException('Listener-Registrierung fehlt');

    echo "Urlaub permission change handler tests passed\n";
}
