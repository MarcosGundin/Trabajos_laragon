<?php
//EN ESTA ARCHIVO GUARDO LAS VISDTAS DE LA APP, ES DECIR TODOS LOS HTML

declare(strict_types=1);


function renderTaskTable(array $tasks): string
{
    $html = '<table>';
    $html .= '<tr><th>Id Tarea</th><th>Nombre</th><th>Asignatura</th><th>Descripción</th><th>Día de Entrega</th><th>Importancia</th><th>Estado</th></tr>';

    foreach ($tasks as $task){
        $id = (string)e(($task['idTarea']));
        $nombre = (string)e($task['Nombre']);
        $asignatura = (string)e($task['Asignatura']);
        $descripcion = (string)e($task['Descripción']);
        $dia = (string)e($task['DiaEntrega']);
        $importancia = (string)e($task['importancia']);
        $estado = (string)e($task['estado']);

        $html .= "<tr><td>{$id}</td><td>{$nombre}</td><td>{$asignatura}</td><td>{$descripcion}</td><td>{$dia}</td><td>{$importancia}</td><td>{$estado}</td></tr>";
    }

    return $html . '</table>';
}