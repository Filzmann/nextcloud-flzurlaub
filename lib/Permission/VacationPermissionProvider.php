<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Permission;

use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;
use OCA\FlzUrlaub\Service\VacationPermissionOverrideService;
use OCA\FlzUrlaub\Service\VacationSettingsService;

final class VacationPermissionProvider implements PermissionProvider
{
    public function __construct(private VacationPermissionSourceInterface $source, private ?VacationPermissionOverrideService $overrides = null)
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
            $this->rule('Urlaub', 'Eigene geplante Urlaube', 'Planen und ändern; genehmigte Urlaube benötigen Genehmigungsrecht', VacationCapability::MANAGE_OWN_WRITE, 'Eigene Planung anlegen/ändern', 'own-planned-vacation', PermissionCondition::self()),
            $this->rule('Urlaub', 'Eigene geplante Urlaube', 'Löschen; genehmigte Urlaube benötigen Genehmigungsrecht', VacationCapability::MANAGE_OWN_DELETE, 'Eigene Planung löschen', 'own-planned-vacation', PermissionCondition::self()),
            $this->rule('Urlaub', 'Alle Urlaube', 'Native Nextcloud-Administration mit aktiver app-lokaler Freigabe (maximal 24 Stunden)', VacationCapability::MANAGE_ALL, 'Alle Urlaube verwalten', 'all-vacations', PermissionCondition::all([PermissionCondition::nextcloudAdmin(), PermissionCondition::temporaryAppAdminGrant()])),
            $this->rule('Technische Administration', 'Synthetisches Demo-Pack', 'Nur Installation synthetischer Demodaten; kein fachlicher Vollzugriff', VacationCapability::DEMO_INSTALL, 'Demo-Pack installieren', 'synthetic-demo', PermissionCondition::nextcloudAdmin()),
            $this->rule('Datenschutz', 'Temporäre Adminfreigaben', 'Freigaben und Historie app-lokal verwalten', VacationCapability::ADMIN_GRANT_MANAGE, 'Temporäre Adminfreigaben verwalten', 'admin-grants', PermissionCondition::group('Datenschutzbeauftragte')),
            $this->rule('Datenschutz', 'Retention-REVIEW', 'REVIEW-Regel und Vorschau verwalten; keine automatische Löschung', VacationCapability::RETENTION_MANAGE, 'Retention-REVIEW verwalten', 'retention-review', PermissionCondition::group('Datenschutzbeauftragte')),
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
            $rules[] = $this->rule('Urlaubsansicht', 'Organisationssicht', 'Nur der durch VacationVisibilityPolicy erlaubte Personenausschnitt', VacationCapability::VIEW_SCOPE, 'Urlaubsansicht lesen', 'visibility-policy', $this->anyCondition($roleGroups));
        }
        if ($teams !== [])
        {
            $rules[] = $this->rule('Urlaubsansicht', 'Eigenes Team', 'Gemeinsames Assistenzteam des eigenen Teams lesen', VacationCapability::VIEW_TEAM, 'Teamurlaub lesen', 'team:own', $this->anyCondition($teams));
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
                $rules[] = $this->rule('Urlaub', 'Direkt unterstellte Rolle ' . $definition->roleLabel((string)$targetKey), 'Genehmigen' . $area, VacationCapability::APPROVE_SUBORDINATE_EXECUTE, 'Direkt unterstellte Urlaube genehmigen', 'target-role:' . $targetKey, PermissionCondition::group($actorGroup));
                $rules[] = $this->rule('Urlaub', 'Direkt unterstellte Rolle ' . $definition->roleLabel((string)$targetKey), 'Genehmigte Urlaube bearbeiten' . $area, VacationCapability::APPROVE_SUBORDINATE_WRITE, 'Direkt unterstellte Urlaube bearbeiten', 'target-role:' . $targetKey, PermissionCondition::group($actorGroup));
            }
        }

        $eb = (string)$definition->roleGroupId('eb');
        if ($teams !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Eigenes Team', 'Genehmigung durch zuständige Einsatzbegleitung für alle Teammitglieder des eigenen Teams; andere EB sowie BL/Stv. BL im Team bleiben ausgenommen', VacationCapability::APPROVE_TEAM, 'Urlaub von Teammitgliedern genehmigen', 'team:own', PermissionCondition::all([$this->anyCondition($teams), PermissionCondition::group($eb)]));
        }

        $asnPeer = $this->source->asnPeerGroup();
        $editGroups = array_values(array_filter($this->source->enabledPeerEditGroups(), static fn($group) => $group !== $asnPeer));
        if (in_array($asnPeer, $this->source->enabledPeerEditGroups(), true) && $teams !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Eigenes Team', 'Freigeschaltete Bearbeitung geplanter Urlaube unter Assistenzkolleg*innen des eigenen Teams', VacationCapability::EDIT_ASN_PEER, 'Teamurlaub als Peer bearbeiten', 'team:own', $this->anyCondition($teams));
        }
        if ($editGroups !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Peer-Gruppe', 'Geplante Urlaube ausdrücklich freigeschalteter Kolleg*innen bearbeiten; Bereichsgrenzen bleiben wirksam', VacationCapability::EDIT_PEER, 'Peer-Urlaub bearbeiten', 'peer:configured', $this->anyCondition($editGroups));
        }
        $approvalGroups = array_values(array_filter($this->source->enabledPeerApprovalGroups(), static fn($group) => $group !== $asnPeer));
        if (in_array($asnPeer, $this->source->enabledPeerApprovalGroups(), true) && $teams !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Eigenes Team', 'Freigeschaltete Genehmigung unter Assistenzkolleg*innen des eigenen Teams; eigene Genehmigung bleibt gesperrt', VacationCapability::APPROVE_ASN_PEER, 'Teamurlaub als Peer genehmigen', 'team:own', $this->anyCondition($teams));
        }
        if ($approvalGroups !== [])
        {
            $rules[] = $this->rule('Urlaub', 'Peer-Gruppe', 'Ausdrücklich freigeschaltete Peergenehmigung; Bereichsgrenzen und Selbstgenehmigungsverbot bleiben wirksam', VacationCapability::APPROVE_PEER, 'Peer-Urlaub genehmigen', 'peer:configured', $this->anyCondition($approvalGroups));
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
        // App-lokale Gruppen-Overrides aus der Berechtigungsmatrix erweitern die Bedingung alternativ.
        $overrideGroups = $this->overrides?->overrides()[$key] ?? [];
        if ($overrideGroups !== []) {
            $condition = PermissionCondition::any([$condition, ...array_map(static fn(string $g): PermissionCondition => PermissionCondition::group($g), $overrideGroups)]);
        }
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
