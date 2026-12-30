<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCA\FlzUrlaub\Vendor\Filzmann\Shared\Organization\V1\OrganizationDefinitionSnapshot;

/**
 * App-local, read-only projection of the public flz_organization definition.
 * Zugriffs- und Teamlogik liegt zentral in der Kategorie-A-Basisklasse
 * OrganizationDefinitionSnapshot.
 */
final class VacationOrganizationDefinition extends OrganizationDefinitionSnapshot
{
}
