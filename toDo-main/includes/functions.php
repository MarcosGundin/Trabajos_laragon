<?php
declare(strict_types=1);

/** Escapa texto para imprimirlo de forma segura en HTML. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Lee todas las tareas del CSV y devuelve una lista de arrays asociativos. */
function readTasks(string $file): array
{
    if (!is_file($file) || !is_readable($file)) {
        return [];
    }

    $handle = fopen($file, 'r');

    if ($handle === false) {
        return [];
    }

    $tasks = [];

    flock($handle, LOCK_SH);

    $header = fgetcsv($handle);

    if ($header !== false) {
        while (($row = fgetcsv($handle)) !== false) {

            if (count($row) !== count($header)) {
                continue;
            }

            $task = array_combine($header, $row);

            if ($task !== false) {
                $tasks[] = $task;
            }
        }
    }

    flock($handle, LOCK_UN);
    fclose($handle);

    return $tasks;
}
