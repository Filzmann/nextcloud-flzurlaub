<?php

declare(strict_types=1);

namespace OCP { interface IRequest {} }
namespace OC { class CapabilitiesManager { public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; } } }
namespace OCP { final class Server { public static ?\OC\CapabilitiesManager $capabilitiesManager = null; public static function get(string $class): mixed { if ($class === '\\OC\\CapabilitiesManager') { if (self::$capabilitiesManager === null) throw new \RuntimeException('kein Capability-Manager registriert'); return self::$capabilitiesManager; } throw new \RuntimeException('unbekannter Dienst: ' . $class); } } }
namespace OCP\AppFramework { class Controller { public function __construct(string $appName,\OCP\IRequest $request){} } }
namespace OCP\AppFramework\Http { final class TemplateResponse { public function __construct(public string $app,public string $template,public array $params=[]){} } }
namespace OCP\AppFramework\Http\Attribute { #[\Attribute] final class NoAdminRequired {} #[\Attribute] final class NoCSRFRequired {} }
namespace OCA\FlzUrlaub\AppInfo { final class Application { public const APP_ID='flzurlaub'; } }
namespace OCA\FlzUrlaub\Service { final class TemporaryAdminAccessService implements \OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager { public function __construct(public bool $canManage,public bool $needsGrant){}public function canManageGrants():bool{return $this->canManage;}public function currentAdminNeedsGrant():bool{return $this->needsGrant;}public function state():array{return ['maxDurationMinutes'=>1440,'history'=>[]];}public function activate(string $targetUid,int $durationMinutes):array{return [];}public function revoke(string $targetUid):bool{return true;} } }

namespace {
    use OCA\FlzUrlaub\Controller\PageController;
    use OCA\FlzUrlaub\Service\TemporaryAdminAccessService;
    use OC\CapabilitiesManager;
    use OCP\IRequest;
    use OCP\Server;

    final class FakeCapabilitiesManager extends CapabilitiesManager {
        public function __construct(private array $capabilities) {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return $this->capabilities; }
    }
    final class ThrowingCapabilitiesManager extends CapabilitiesManager {
        public function getCapabilities(bool $public = false, bool $initialState = false): array { throw new \RuntimeException('Capabilities nicht verfügbar'); }
    }

    $request = new class implements IRequest {};
    $dpActive = ['flz_data_protection' => ['available' => true, 'dpo_configured' => true]];

    // Positiv: flz_data_protection available+dpo_configured=true und Grant fehlt → Warnung sichtbar
    Server::$capabilitiesManager = new FakeCapabilitiesManager($dpActive);
    $response=(new PageController($request,new TemporaryAdminAccessService(true,true)))->index();
    if($response->app!=='flzurlaub'||$response->template!=='index'||$response->params!==['canManageAdminAccess'=>true,'showMissingAdminGrant'=>true,'showAdminAccessLink'=>true])throw new RuntimeException('Hauptoberfläche erhält nicht die sichere DPO-Rollenmatrix.');

    // Positiv: DPO-Rolle konfiguriert, aber Grant vorhanden → keine Warnung
    Server::$capabilitiesManager = new FakeCapabilitiesManager($dpActive);
    $noGrant=(new PageController($request,new TemporaryAdminAccessService(true,false)))->index();
    if(($noGrant->params['showMissingAdminGrant']??true)!==false)throw new RuntimeException('Ohne fehlenden Grant wird trotzdem gewarnt.');

    // Negativ: Capability fehlt → keine Warnung trotz fehlendem Grant
    Server::$capabilitiesManager = new FakeCapabilitiesManager([]);
    $missing=(new PageController($request,new TemporaryAdminAccessService(true,true)))->index();
    if(($missing->params['showMissingAdminGrant']??true)!==false||($missing->params['showAdminAccessLink']??true)!==false)throw new RuntimeException('Fehlende flz_data_protection-Capabilityblendet die Admin-Warnung nicht aus.');

    // Negativ: dpo_configured=false → keine Warnung trotz fehlendem Grant
    Server::$capabilitiesManager = new FakeCapabilitiesManager(['flz_data_protection' => ['available' => true, 'dpo_configured' => false]]);
    $noDpo=(new PageController($request,new TemporaryAdminAccessService(true,true)))->index();
    if(($noDpo->params['showMissingAdminGrant']??true)!==false||($noDpo->params['showAdminAccessLink']??true)!==false)throw new RuntimeException('Nicht konfigurierte DPO-Rolle blendet die Admin-Warnung nicht aus.');

    // Negativ: available=false → keine Warnung trotz fehlendem Grant
    Server::$capabilitiesManager = new FakeCapabilitiesManager(['flz_data_protection' => ['available' => false, 'dpo_configured' => true]]);
    $unavailable=(new PageController($request,new TemporaryAdminAccessService(true,true)))->index();
    if(($unavailable->params['showMissingAdminGrant']??true)!==false)throw new RuntimeException('Nicht verfügbare Datenschutz-App blendet die Admin-Warnung nicht aus.');

    // Negativ: Capability-Zugriff wirft → Fallback auf keine Warnung
    Server::$capabilitiesManager = new ThrowingCapabilitiesManager();
    $throwing=(new PageController($request,new TemporaryAdminAccessService(true,true)))->index();
    if(($throwing->params['showMissingAdminGrant']??true)!==false)throw new RuntimeException('Fehler beim Capability-Zugriff wird nicht sicher auf "keine Warnung" abgebildet.');

    // Negativ: nativer Admin ohne Datenschutzrolle erhält keinen Freigabelink (mit aktiver Capability)
    Server::$capabilitiesManager = new FakeCapabilitiesManager($dpActive);
    $nativeAdminOnly=(new PageController($request,new TemporaryAdminAccessService(false,true)))->index();
    if(($nativeAdminOnly->params['showAdminAccessLink']??true)!==false)throw new RuntimeException('Nativer Admin ohne Datenschutzrolle erhält einen Freigabelink.');
    echo "Filzmann Urlaubsplanung page controller execution test passed\n";
}
