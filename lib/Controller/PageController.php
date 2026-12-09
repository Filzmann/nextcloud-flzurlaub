<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Controller;

use OCA\FlzUrlaub\AppInfo\Application;
use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManager;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;

final class PageController extends Controller {
    public function __construct(IRequest $request, private TemporaryAdminAccessManager $adminAccess) { parent::__construct(Application::APP_ID, $request); }
    #[NoCSRFRequired]
    #[NoAdminRequired]
    public function index(): TemplateResponse {
        $canManageAdminAccess=$this->adminAccess->canManageGrants();
        $dpActive = false;
        try {
            $caps = \OCP\Server::get('\\OC\\CapabilitiesManager')->getCapabilities();
            $dp = $caps['flz_data_protection'] ?? null;
            $dpActive = is_array($dp) && ($dp['available'] ?? false) === true && ($dp['dpo_configured'] ?? false) === true;
        } catch (\Throwable $e) { $dpActive = false; }
        $showMissingAdminGrant = $dpActive && $this->adminAccess->currentAdminNeedsGrant();
        return new TemplateResponse(Application::APP_ID,'index',[
            'canManageAdminAccess'=>$canManageAdminAccess,
            'showMissingAdminGrant'=>$showMissingAdminGrant,
            'showAdminAccessLink' => $canManageAdminAccess && $showMissingAdminGrant,
        ]);
    }
}
