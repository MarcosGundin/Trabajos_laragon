<?php

declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Lista Tareas';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/includes/navbar.php';
////////////////////////////////////////////////////////////////////////
?>
<h1><?= $pageTitle ?></h1>
<?php
$tasks = readTasks(USUARIOS_FILE);

echo renderTaskTable($tasks);

///////////////////////////////////////////////////////////////////////
require_once __DIR__ . '/includes/footer.php';

