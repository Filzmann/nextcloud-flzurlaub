<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Permission;

/**
 * Kanonische Capability-Schlüssel der Urlaubsplanung. Dieselben Konstanten
 * werden vom PermissionProvider (Projektion in die Berechtigungsmatrix) und vom
 * VacationCapabilityService (serverseitige Durchsetzung je Aktion) verwendet;
 * so greifen die in der Matrix gezeigten Berechtigungen wirklich im Runtime-Pfad.
 */
final class VacationCapability
{
    public const VIEW_SCOPE = 'vacation.view-scope';
    public const VIEW_TEAM = 'vacation.view-team';
    public const MANAGE_OWN_WRITE = 'vacation.manage-own.write';
    public const MANAGE_OWN_DELETE = 'vacation.manage-own.delete';
    public const MANAGE_ALL = 'vacation.manage-all';
    public const DEMO_INSTALL = 'vacation.demo.install';
    public const ADMIN_GRANT_MANAGE = 'vacation.admin-grant.manage';
    public const RETENTION_MANAGE = 'vacation.retention.manage';
    public const APPROVE_SUBORDINATE_EXECUTE = 'vacation.approve-subordinate.execute';
    public const APPROVE_SUBORDINATE_WRITE = 'vacation.approve-subordinate.write';
    public const APPROVE_TEAM = 'vacation.approve-team';
    public const EDIT_ASN_PEER = 'vacation.edit-asn-peer';
    public const EDIT_PEER = 'vacation.edit-peer';
    public const APPROVE_ASN_PEER = 'vacation.approve-asn-peer';
    public const APPROVE_PEER = 'vacation.approve-peer';

    private function __construct()
    {
    }
}
