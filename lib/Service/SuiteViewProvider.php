<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCA\FlzUrlaub\Vendor\Filzmann\Shared\AdminAccess\TemporaryAdminAccessManagerPolicy;
use OCP\IL10N;
use OCP\IUser;

/** Nur Berechtigungen und statische UI-Texte für die OrgSuite-Vorschau. */
final class SuiteViewProvider
{
    public function __construct(
        private VacationAccessService $access,
        private TemporaryAdminAccessManagerPolicy $grants,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function __invoke(IUser $target, bool $includeControls): array
    {
        $visible = $this->access->canViewFor($target);
        $sections = [];
        if ($visible && $includeControls)
        {
            $controls = [
                $this->l10n->t('Team'),
                $this->l10n->t('Jahr'),
            ];
            if ($this->access->canPlanOwnVacationFor($target))
            {
                $controls[] = $this->l10n->t('Eintragen');
            }
            $sections[] = [
                'label' => $this->l10n->t('Filzmann Urlaubsplanung'),
                'controls' => $controls,
            ];
            if ($this->grants->canManageGrants($target->getUID()))
            {
                $sections[] = [
                    'label' => $this->l10n->t('Freigabesteuerung'),
                    'controls' => [$this->l10n->t('Freigabe aktivieren')],
                ];
            }
        }
        return ['visible' => $visible, 'sections' => $sections, 'complete' => !$visible];
    }
}
