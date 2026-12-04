<?php

declare(strict_types=1);

namespace OCP { interface IRequest {} interface IAppConfig { public function getValueString(string $appId, string $key, string $default = ''): string; public function setValueString(string $appId, string $key, string $value): void; } interface IGroupManager { public function get($gid); public function getUserGroupIds($user); public function isAdmin($uid); public function search($search); } interface IUser { public function getUID(); } interface IUserSession { public function getUser(); } }
namespace OCP\AppFramework { class Controller { public function __construct(string $appId,\OCP\IRequest $request){} } final class Http { public const STATUS_BAD_REQUEST=400;public const STATUS_FORBIDDEN=403;public const STATUS_INTERNAL_SERVER_ERROR=500; } }
namespace OCP\AppFramework\Http { final class JSONResponse { public function __construct(private array $data=[],private int $status=200){}public function getData():array{return $this->data;}public function getStatus():int{return $this->status;} } }
namespace OCP\AppFramework\Http\Attribute { #[\Attribute(\Attribute::TARGET_METHOD)] final class NoCSRFRequired {} #[\Attribute(\Attribute::TARGET_METHOD)] final class NoAdminRequired {} }
namespace Psr\Log { interface LoggerInterface { public function error(string $message,array $context=[]):void; } }
namespace OCA\FlzUrlaub\AppInfo { final class Application { public const APP_ID = 'flzurlaub'; } }
namespace {
    use OCA\FlzUrlaub\Controller\AdminSettingsController;
    use OCA\FlzUrlaub\Service\VacationVisibilitySettings;
    use OCP\AppFramework\Http;

    $assert = static function (bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); };

    $config = new class implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $settings = new VacationVisibilitySettings($config);
    $logger = new class implements Psr\Log\LoggerInterface { public array $errors = []; public function error(string $message, array $context = []): void { $this->errors[] = $message; } };
    $groups = new class implements \OCP\IGroupManager {
        public bool $admin = true;
        public function get($gid) { return null; }
        public function getUserGroupIds($user): array { return []; }
        public function isAdmin($uid): bool { return $this->admin; }
        public function search($search): array { return []; }
    };
    $session = new class implements \OCP\IUserSession {
        public ?object $user = null;
        public function getUser(): ?object { return $this->user; }
    };
    $admin = new class implements \OCP\IUser { public function getUID(): string { return 'admin'; } };
    $session->user = $admin;
    $controller = new AdminSettingsController(new class implements \OCP\IRequest {}, $session, $groups, $settings, $logger);

    // Routenvertrag: GET ist read-only (NoCSRFRequired), POST bleibt CSRF-geschützt; beide ohne NoAdminRequired.
    $get = new ReflectionMethod(AdminSettingsController::class, 'get');
    $assert($get->getAttributes(OCP\AppFramework\Http\Attribute\NoCSRFRequired::class) !== [], 'GET muss NoCSRFRequired tragen.');
    $assert($get->getAttributes(OCP\AppFramework\Http\Attribute\NoAdminRequired::class) === [], 'GET darf nicht für Nicht-Admins freigegeben sein.');
    $save = new ReflectionMethod(AdminSettingsController::class, 'save');
    $assert($save->getAttributes(OCP\AppFramework\Http\Attribute\NoCSRFRequired::class) === [], 'POST muss CSRF-geschützt bleiben.');
    $assert($save->getAttributes(OCP\AppFramework\Http\Attribute\NoAdminRequired::class) === [], 'POST darf nicht für Nicht-Admins freigegeben sein.');

    // Admin liest Defaults und speichert gültige Werte.
    $assert($controller->get()->getData()['settings'] === ['teamMode' => 'own', 'officeLeadAllOfficeTeams' => true], 'GET liefert nicht die Default-Einstellungen.');
    $response = $controller->save('organization', false);
    $assert($response->getStatus() === 200 && $response->getData()['settings'] === ['teamMode' => 'organization', 'officeLeadAllOfficeTeams' => false], 'Gültiges Speichern schlägt fehl.');
    $assert($controller->get()->getData()['settings']['teamMode'] === 'organization', 'Gespeicherter Modus ist nicht lesbar.');

    // Ungültiger Modus: 400 ohne Mutation.
    $before = $config->values;
    $response = $controller->save('all', true);
    $assert($response->getStatus() === Http::STATUS_BAD_REQUEST, 'Ungültiger Modus muss 400 liefern.');
    $assert($config->values === $before, 'Ungültiger Modus darf nichts speichern.');

    // Nicht-Admin: 403 auf beiden Pfaden.
    $groups->admin = false;
    $assert($controller->get()->getStatus() === Http::STATUS_FORBIDDEN, 'Nicht-Admin kann GET nicht aufrufen.');
    $assert($controller->save('own', true)->getStatus() === Http::STATUS_FORBIDDEN, 'Nicht-Admin kann POST nicht aufrufen.');
    $groups->admin = true;

    echo "Filzmann Urlaubsplanung admin settings controller tests passed\n";
}
