<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Settings;

use OCA\FlzUrlaub\AppInfo\Application;
use OCA\FlzUrlaub\Service\VacationDemoPackService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

/** Zweck: Bindet app-spezifische Urlaubsadministration in den Nextcloud-Adminbereich ein. */
final class Admin implements ISettings {
    public function __construct(private VacationDemoPackService $demoPack) {
    }

    public function getForm(): TemplateResponse {
        return new TemplateResponse(Application::APP_ID, 'admin', ['demoActive' => $this->demoPack->isActive()]);
    }
    public function getSection(): string { return Application::APP_ID; }
    public function getPriority(): int { return 30; }
}
