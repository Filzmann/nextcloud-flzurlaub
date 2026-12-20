<?php

declare(strict_types=1);

/**
 * Liefert den vollstaendigen serverseitigen Template-Quelltext der App in
 * Render-Reihenfolge: index.php, dabei werden die require-Zeilen fuer
 * Partials (auch verschachtelte) durch den jeweiligen Partial-Inhalt
 * ersetzt. Contract-Tests koennen so Marker und deren Reihenfolge
 * unabhaengig davon pruefen, in welchem Partial sie liegen.
 */
function flzurlaub_template_source(string $appRoot): string
{
    $expand = static function (string $file) use (&$expand): string {
        $dir = dirname($file);
        $src = (string)file_get_contents($file);
        return (string)preg_replace_callback(
            "/require __DIR__ \\. '([^']+\.php)';/",
            static function (array $m) use ($dir, &$expand): string {
                return $expand($dir . '/' . $m[1]);
            },
            $src
        );
    };
    return $expand($appRoot . '/templates/index.php');
}
