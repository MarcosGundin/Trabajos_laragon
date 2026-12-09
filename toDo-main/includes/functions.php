<?php
declare(strict_types=1);

/**
 * Escapa texto para imprimirlo seguro en HTML (evita XSS).
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * funcion que lee las tareas del csv
 */

function readTasks(string $file): array
{
    if (!is_file($file) || !file_exists($file)) {
        return [];
    }
    $h = fopen($file, 'r');
    if ($h === false) {
        return [];
    }

    $tareas = [];

    flock($h, LOCK_SH);
    $header = fgetcsv($h);
    while ($row = fgetcsv($h)) {
        if (count($row) === count($header)) {
            $tareas = array_combine($header, $row);
        }
    }
    flock($h, LOCK_UN);
    fclose($h);
    return $tareas;
}

