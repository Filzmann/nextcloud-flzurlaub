<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;
use OCA\FlzUrlaub\Service\VacationSettingsService;

final class VacationPermissionProvider implements PermissionProvider
{
    public function __construct(private VacationPermissionSourceInterface $source)
    {
    }

    public function descriptor(): PermissionProviderDescriptor
    {
        return new PermissionProviderDescriptor(
            'flzurlaub',
            'Filzmann Urlaubsplanung',
            '1.0',
            ['permissions'],
        );
    }

    public function collect(): PermissionProviderResult
    {
        $definition = $this->source->definition();
        $teams = $this->source->teamGroupIds();
        $rules = [
            $this->rule('Urlaub', 'Eigene geplante Urlaube', 'Planen, ändern und löschen; genehmigte Urlaube benötigen Genehmigungsrecht', 'vacation.manage-own', 'Eigene Planung verwalten', 'own-planned-vacation', PermissionCondition::self()),
            $this->rule('Urlaub', 'Alle Urlaube', 'Native Nextcloud-Administration mit aktiver app-lokaler Freigabe (maximal 24 Stunden)', 'vacation.manage-all', 'Alle Urlaube verwalten', 'all-vacations', PermissionCondition::all([PermissionCondition::nextcloudAdmin(), PermissionCondition::temporaryAppAdminGrant()])),
            $this->rule('Technische Administration', 'Synthetisches Demo-Pack', 'Nur Installation synthetischer Demodaten; kein fachlicher Vollzugriff', 'vacation.demo.install', 'Demo-Pack installieren', 'synthetic-demo', PermissionCondition::nextcloudAdmin()),
            $this->rule('Datenschutz', 'Temporäre Adminfreigaben', 'Freigaben und Historie app-lokal verwalten', 'vacation.admin-grant.manage', 'Temporäre Adminfreigaben verwalten', 'admin-grants', PermissionCondition::group('Datenschutzbeauftragte')),
            $this->rule('Datenschutz', 'Retention-REVIEW', 'REVIEW-Regel und Vorschau verwalten; keine automatische Löschung', 'vacation.retention.manage', 'Retention-REVIEW verwalten', 'retention-review', PermissionCondition::group('Datenschutzbeauftragte')),
        ];
        if ($definition === null)
        {
            return new PermissionProviderResult(
                $rules,
                false,
                ['flz_organization-V1-Organisationsvertrag nicht verfügbar'],
            );
        }

        // Rollen- und Teamprojektionen erfolgen nicht pro Rolle/Team einzeln, sondern
        // einmal konsolidiert; das konkrete Team folgt zur Laufzeit aus der
        // Teammitgliedschaft des Akteurs.
        $roleGroups = array_values($definition->roleGroupIds());
        if ($roleGroups !== [])
        {
            $rules[] = $this->rule('Urlaubsansicht', 'Organisationssicht', 'Nur der durch VacationVisibilityPolicy erlaubte Personenausschnitt', 'vacation.view-scope', 'Urlaubsansicht lesen', 'visibility-policy', $this->anyCondition($roleGroups));
        }
        if ($teams !== [])
        {
            $rules[] = $this->rule('Urlaubsansicht', 'Eigenes Team', 'Gemeinsames Assistenzteam des eigenen Teams lesen', 'vacation.view-team', 'Teamurlaub lesen', 'team:own', $this->anyCondition($teams));
        }
        foreach ($definition->hierarchy() as $actorKey => $targets)
        {
            $actorGroup = $definition->roleGroupId((string)$actorKey);
            if ($actorGroup === null)
            {
                continue;
            }
            foreach ($targets as $targetKey)
            {
                $area = $definition->roleManagementIsAreaScoped((string)$actorKey)
                    ? '; gemeinsamer Bürobereich erforderlich'
                    : '';
                $rules[] = $this->rule('Urlaub', 'Direkt unterstellte Rolle ' . $definition->roleLabel((string)$targetKey), 'Genehmigen und genehmigte Urlaube bearbeiten' . $area, 'vacation.approve-subordinate', 'Direkt unterstellte Urlaube genehmigen', 'target-role:' . $targetKey, PermissionCondition::group($actorGroup));
            }
        }

        $eb = (string)$definition->roleGroupId('eb');
        if ($teams !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Eigenes Team', 'Genehmigung durch zuständige Einsatzbegleitung für alle Teammitglieder des eigenen Teams; andere EB sowie BL/Stv. BL im Team bleiben ausgenommen', 'vacation.approve-team', 'Urlaub von Teammitgliedern genehmigen', 'team:own', PermissionCondition::all([$this->anyCondition($teams), PermissionCondition::group($eb)]));
        }

        $asnPeer = $this->source->asnPeerGroup();
        $editGroups = array_values(array_filter($this->source->enabledPeerEditGroups(), static fn($group) => $group !== $asnPeer));
        if (in_array($asnPeer, $this->source->enabledPeerEditGroups(), true) && $teams !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Eigenes Team', 'Freigeschaltete Bearbeitung geplanter Urlaube unter Assistenzkolleg*innen des eigenen Teams', 'vacation.edit-asn-peer', 'Teamurlaub als Peer bearbeiten', 'team:own', $this->anyCondition($teams));
        }
        if ($editGroups !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Peer-Gruppe', 'Geplante Urlaube ausdrücklich freigeschalteter Kolleg*innen bearbeiten; Bereichsgrenzen bleiben wirksam', 'vacation.edit-peer', 'Peer-Urlaub bearbeiten', 'peer:configured', $this->anyCondition($editGroups));
        }
        $approvalGroups = array_values(array_filter($this->source->enabledPeerApprovalGroups(), static fn($group) => $group !== $asnPeer));
        if (in_array($asnPeer, $this->source->enabledPeerApprovalGroups(), true) && $teams !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Eigenes Team', 'Freigeschaltete Genehmigung unter Assistenzkolleg*innen des eigenen Teams; eigene Genehmigung bleibt gesperrt', 'vacation.approve-asn-peer', 'Teamurlaub als Peer genehmigen', 'team:own', $this->anyCondition($teams));
        }
        if ($approvalGroups !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Peer-Gruppe', 'Ausdrücklich freigeschaltete Peergenehmigung; Bereichsgrenzen und Selbstgenehmigungsverbot bleiben wirksam', 'vacation.approve-peer', 'Peer-Urlaub genehmigen', 'peer:configured', $this->anyCondition($approvalGroups));
        }

        $status = $this->source->authorizationStatus();
        return new PermissionProviderResult(
            $rules,
            $status === VacationSettingsService::VALID,
            $status === VacationSettingsService::VALID ? [] : ['Urlaubsautorisierung: ' . $status],
        );
    }

    /** @param list<string> $groups */
    private function anyCondition(array $groups): PermissionCondition
    {
        return PermissionCondition::any(array_map(static fn(string $group): PermissionCondition => PermissionCondition::group($group), $groups));
    }

    private function rule(
        string $type,
        string $name,
        string $detail,
        string $key,
        string $label,
        string $scope,
        PermissionCondition $condition,
    ): PermissionRule
    {
        return new PermissionRule(
            $type,
            $name,
            $detail,
            $key,
            $label,
            'allow',
            $scope,
            $condition,
            'flzurlaub:VacationAccessService',
            'high',
        );
    }
}
