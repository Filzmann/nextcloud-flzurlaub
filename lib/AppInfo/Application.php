<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\AppInfo;

use OCA\FlzUrlaub\Listener\SuiteViewProviderListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;

use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCA\FlzUrlaub\Listener\AbsenceEmployeeDiscoveryListener;
use OCA\FlzUrlaub\Listener\AbsenceQueryListener;
use OCA\FlzUrlaub\Listener\DemoContentStateChangedListener;
use OCA\FlzUrlaub\Listener\IntegrationCapabilityQueryListener;
use OCA\FlzUrlaub\Listener\PlannedLoadQueryListener;
use OCA\FlzUrlaub\Listener\StandaloneNavigationListener;
use OCA\FlzUrlaub\Permission\NextcloudVacationPermissionSource;
use OCA\FlzUrlaub\Permission\VacationPermissionChangeHandlerListener;
use OCA\FlzUrlaub\Permission\VacationPermissionProviderListener;
use OCA\FlzUrlaub\Permission\VacationPermissionSourceInterface;
use OCA\FlzUrlaub\Privacy\VacationProcessingMetadataProviderListener;
use OCA\FlzUrlaub\Privacy\VacationPrivacyProviderListener;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\DbTemporaryAdminAccessRepository;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\GroupTemporaryAdminAccessManagerPolicy;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessChecker;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessRepositoryInterface;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessService;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\IDBConnection;
use OCP\Lock\ILockingProvider;
use OCP\IGroupManager;
use OCP\App\IAppManager;
use OC\CapabilitiesManager;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use Throwable;

/** Zweck: Registriert Abwesenheits-, Capability- und Standalone-Navigationsverträge im Nextcloud-Bootstrap. */
final class Application extends App implements IBootstrap
{
    public const APP_ID = AppId::VALUE;

    public function __construct(array $urlParams = [])
    {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewProviderListener::class);
        $context->registerCapability(\OCA\FlzUrlaub\Capability\ProductFamilyCapability::class);
        // flz_organization Event-Listener nur registrieren, wenn Event-Klassen verfügbar sind
        // Standalone-Zustand: Fehlende Provider-Apps sind gültig, kein Fatal
        // App-Praesenz statt class_exists auf die Fremdklasse: ein frueher class_exists-
        // Aufruf (App-Boot-Reihenfolge) wuerde den Autoload-Fehlschlag im Composer-Loader
        // cachen und die Event-Klasse des Providers fuer den ganzen Prozess unladbar machen.
        $appManager = \OC::$server->get(\OCP\App\IAppManager::class);
        if ($appManager->isEnabledForUser('flz_organization'))
        {
            $context->registerEventListener(
                'OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceEmployeeDiscoveryEvent',
                AbsenceEmployeeDiscoveryListener::class
            );
        }

        if ($appManager->isEnabledForUser('flz_organization'))
        {
            $context->registerEventListener(
                'OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceQueryEvent',
                AbsenceQueryListener::class
            );
        }

        if ($appManager->isEnabledForUser('flz_organization'))
        {
            $context->registerEventListener(
                'OCA\\FlzOrganization\\PublicApi\\V1\\IntegrationCapabilityQueryEvent',
                IntegrationCapabilityQueryListener::class
            );
        }

        if ($appManager->isEnabledForUser('flz_kapazitaet'))
        {
            $context->registerEventListener(
                'OCA\\FlzKapazitaet\\PublicApi\\V1\\PlannedLoadQueryEvent',
                PlannedLoadQueryListener::class
            );
        }

        $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, VacationPrivacyProviderListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, VacationProcessingMetadataProviderListener::class);
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, VacationPermissionProviderListener::class);
        $context->registerEventListener(RegisterPermissionChangeHandlersEvent::class, VacationPermissionChangeHandlerListener::class);
        $context->registerServiceAlias(VacationPermissionSourceInterface::class, NextcloudVacationPermissionSource::class);
        // App-lokaler Admin-Vollzugriff (ADR 0004) kommt aus dem Kategorie-A-Bundle;
        // Tabelle und Manager-Gruppe bleiben app-lokal konfiguriert.
        $context->registerService(DbTemporaryAdminAccessRepository::class, static fn($c): DbTemporaryAdminAccessRepository => new DbTemporaryAdminAccessRepository($c->get(IDBConnection::class), 'flz_vacation_admin_access', $c->get(ILockingProvider::class)));
        $context->registerServiceAlias(TemporaryAdminAccessRepositoryInterface::class, DbTemporaryAdminAccessRepository::class);
        $context->registerService(GroupTemporaryAdminAccessManagerPolicy::class, static fn($c): GroupTemporaryAdminAccessManagerPolicy => new GroupTemporaryAdminAccessManagerPolicy($c->get(IGroupManager::class), 'Datenschutzbeauftragte'));
        $context->registerServiceAlias(TemporaryAdminAccessManagerPolicy::class, GroupTemporaryAdminAccessManagerPolicy::class);
        $context->registerServiceAlias(TemporaryAdminAccessChecker::class, TemporaryAdminAccessService::class);
        $context->registerServiceAlias(TemporaryAdminAccessManager::class, TemporaryAdminAccessService::class);
        $context->registerEventListener(RegisterRetentionProvidersEvent::class, VacationPrivacyProviderListener::class);
        // Standalone-Navigation konsumiert das zentrale SuiteNavigation-Modul aus
        // flz_shared 0.5.0 (Vendor-Bundle); der orgsuite-SuiteMenuCapability-Vertrag
        // wird ausschliesslich ueber die oeffentliche OCP-Capabilities-API gelesen.
        $context->registerService(StandaloneNavigationListener::class, static function ($c): StandaloneNavigationListener {
            try {
                $capabilities = $c->get(CapabilitiesManager::class);
            } catch (Throwable) {
                // Kein aufloesbarer CapabilitiesManager: Listener faellt auf leere Capabilities zurueck.
                $capabilities = null;
            }
            return new StandaloneNavigationListener(
                $c->get(IUserSession::class),
                $c->get(IAppManager::class),
                $c->get(INavigationManager::class),
                $capabilities,
                $c->get(IURLGenerator::class),
                $c->get(IL10N::class),
            );
        });
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        // Gemeinsamer Demo-Content-Vertrag V1 (DC-01): zentraler Aktiv-/Deaktivierungs-Status wird app-eigen abgebildet.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
    }

    public function boot(IBootContext $context): void
    {
    }
}
