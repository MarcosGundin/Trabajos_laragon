<?php
declare(strict_types=1);

const APP_NAME = 'To doo';
const APP_OWNER = 'Marcos Gundin Navarro';


const APP_MENU = [
    'index.php' => 'Inicio',
    'listall.php' => 'Lista Tareas',
    'insertTask.php' => 'Insertar tarea'
];

const USUARIOS_FILE = __DIR__ . '/../data/tasks.csv';

const HEADER_TASK = [
    'idTarea',
    'Nombre',
    'Asignatura',
    'Descripción',
    'DiaEntrega',
    'importancia',
    'estado'
];