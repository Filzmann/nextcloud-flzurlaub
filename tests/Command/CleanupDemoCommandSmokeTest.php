<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$command = file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
$info = file_get_contents($root . '/appinfo/info.xml');
if (in_array(false, [$command, $info], true)) throw new RuntimeException('Urlaubs-Demo-Cleanup ist unvollständig.');
foreach (['VacationDemoPackService', '->cleanup()', 'flzurlaub:demo:cleanup'] as $contract) if (!str_contains($command, $contract)) throw new RuntimeException("Demo-Cleanup-Command delegiert nicht: {$contract}");
foreach (['<command>OCA\\FlzUrlaub\\Command\\CleanupDemoCommand</command>'] as $contract) if (!str_contains($info, $contract)) throw new RuntimeException("Cleanup-Command-Registrierung fehlt: {$contract}");

echo "CleanupDemoCommandSmokeTest: OK\n";
