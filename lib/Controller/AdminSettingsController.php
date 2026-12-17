<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Controller;

use InvalidArgumentException;
use OCA\FlzUrlaub\AppInfo\Application;
use OCA\FlzUrlaub\Service\VacationVisibilitySettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IL10N;
use OCP\IUserSession;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Zweck: Dünne Admin-API für die app-lokale Sichtbarkeits-Konfiguration.
 * Zusammenspiel: Admin-Seite -> AdminSettingsController -> VacationVisibilitySettings (IAppConfig).
 * Vertrag: Nur native Nextcloud-Admins; Schreiben ist CSRF-geschützt und validiert.
 * Sichtbarkeit erteilt niemals Schreib- oder Genehmigungsrechte (Trennung Berechtigung/Rolle).
 */
final class AdminSettingsController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private VacationVisibilitySettings $settings,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoCSRFRequired]
    public function get(): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        return new JSONResponse(['settings' => $this->settings->settings()]);
    }

    public function save(string $teamMode, bool $officeLeadAllOfficeTeams): JSONResponse {
        if (!$this->isAdmin()) return $this->denied();
        try {
            $saved = $this->settings->save(['teamMode' => $teamMode, 'officeLeadAllOfficeTeams' => $officeLeadAllOfficeTeams]);
            return new JSONResponse(['settings' => $saved]);
        } catch (InvalidArgumentException $error) {
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_BAD_REQUEST);
        } catch (Throwable $error) {
            $this->logger->error('Sichtbarkeits-Einstellungen konnten nicht gespeichert werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t('Die Einstellungen konnten nicht gespeichert werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    private function isAdmin(): bool {
        $user = $this->session->getUser();
        return $user !== null && $this->groups->isAdmin($user->getUID());
    }

    private function denied(): JSONResponse {
        return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
    }
}
