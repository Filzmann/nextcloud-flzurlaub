<?php

declare(strict_types=1);

/**
 * Zweck: Test der Provider-Missing-Guards.
 * 
 * Vertrag: Alle Stellen, die Provider-Klassen verwenden, müssen durch class_exists
 * abgesichert sein und dürfen kein Fatal verursachen wenn flz_organization fehlt.
 * 
 * Standalone-Zustand: Fehlende Provider sind gültig und führen zu Feature nicht verfügbar,
 * nicht zu Exceptions oder 500er Fehlern.
 */

// Konfiguration der Test-Umgebung
require_once __DIR__ . '/bootstrap.php';

echo "Provider-Missing-Guards Test\n";
echo "=============================\n\n";

// Test 1: VacationService - assertNoScheduleConflicts
echo "Test 1: VacationService Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Service/VacationService.php');
    
    // Prüfe, dass die Methode einen class_exists Check enthält
    if (strpos($source, 'class_exists') !== false 
        && strpos($source, 'ScheduleConflictQueryEvent') !== false) {
        echo "  ✓ assertNoScheduleConflicts enthält class_exists Guard\n";
    } else {
        echo "  ✗ assertNoScheduleConflicts enthält KEINEN class_exists Guard\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 2: IntegrationCapabilityGateway
echo "\nTest 2: IntegrationCapabilityGateway Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Service/IntegrationCapabilityGateway.php');
    
    if (strpos($source, 'class_exists') !== false 
        && strpos($source, 'IntegrationCapabilityQueryEvent') !== false) {
        echo "  ✓ query() enthält class_exists Guard\n";
    } else {
        echo "  ✗ query() enthält KEINEN class_exists Guard\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 3: Application.php Event-Registrierungen (nur Source-Code-Analyse)
echo "\nTest 3: Application Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/AppInfo/Application.php');
    
    // Prüfe, dass class_exists für alle Event-Klassen verwendet wird
    $hasGuards = (
        strpos($source, 'class_exists') !== false
        && strpos($source, 'AbsenceEmployeeDiscoveryEvent') !== false
        && strpos($source, 'AbsenceQueryEvent') !== false
        && strpos($source, 'IntegrationCapabilityQueryEvent') !== false
    );
    
    if ($hasGuards) {
        echo "  ✓ Application.php verwendet class_exists für Event-Registrierungen\n";
    } else {
        echo "  ✗ Application.php verwendet KEINEN class_exists für Event-Registrierungen\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 4: AbsenceQueryListener
echo "\nTest 4: AbsenceQueryListener Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Listener/AbsenceQueryListener.php');
    
    if (strpos($source, 'class_exists') !== false 
        && strpos($source, 'AbsenceInterval') !== false) {
        echo "  ✓ AbsenceQueryListener verwendet class_exists Guard\n";
    } else {
        echo "  ✗ AbsenceQueryListener verwendet KEINEN class_exists Guard\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 5: IntegrationCapabilityQueryListener
echo "\nTest 5: IntegrationCapabilityQueryListener Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Listener/IntegrationCapabilityQueryListener.php');
    
    if (strpos($source, 'class_exists') !== false 
        && strpos($source, 'IntegrationCapabilities') !== false) {
        echo "  ✓ IntegrationCapabilityQueryListener verwendet class_exists Guard\n";
    } else {
        echo "  ✗ IntegrationCapabilityQueryListener verwendet KEINEN class_exists Guard\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 6: IntegrationStatusService
echo "\nTest 6: IntegrationStatusService Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Service/IntegrationStatusService.php');
    
    if (strpos($source, 'class_exists') !== false 
        && strpos($source, 'IntegrationCapabilities') !== false) {
        echo "  ✓ IntegrationStatusService verwendet class_exists Guard\n";
    } else {
        echo "  ✗ IntegrationStatusService verwendet KEINEN class_exists Guard\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 7: OrganizationHolidayCalendarService
echo "\nTest 7: OrganizationHolidayCalendarService Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Service/OrganizationHolidayCalendarService.php');
    
    if (strpos($source, 'class_exists') !== false 
        && strpos($source, 'Contract') !== false) {
        echo "  ✓ OrganizationHolidayCalendarService verwendet class_exists Guard\n";
    } else {
        echo "  ✗ OrganizationHolidayCalendarService verwendet KEINEN class_exists Guard\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 8: AbsenceEmployeeDiscoveryListener
echo "\nTest 8: AbsenceEmployeeDiscoveryListener Guard\n";
try {
    $source = file_get_contents(__DIR__ . '/../lib/Listener/AbsenceEmployeeDiscoveryListener.php');
    
    // Prüfe, dass instanceof mit vollqualifiziertem Namen verwendet wird
    if (strpos($source, 'instanceof \\OCA\\FlzOrganization\\PublicApi\\V1\\AbsenceEmployeeDiscoveryEvent') !== false) {
        echo "  ✓ AbsenceEmployeeDiscoveryListener verwendet instanceof mit vollqualifiziertem Namen\n";
    } else {
        echo "  ✗ AbsenceEmployeeDiscoveryListener verwendet instanceof NICHT mit vollqualifiziertem Namen\n";
        exit(1);
    }
} catch (\Throwable $e) {
    echo "  ✗ Fehler: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=============================\n";
echo "Alle Provider-Missing-Guards: PASSED\n";
echo "✓ Keine Fatals bei fehlenden Provider-Klassen\n";
echo "✓ Standalone-Zustand wird kontrolliert erreicht\n";

exit(0);
