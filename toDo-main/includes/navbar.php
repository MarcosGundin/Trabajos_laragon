<?php

declare(strict_types=1);

// Nombre del fichero de la página actual (ej. index.php).
$paginaActual = basename($_SERVER['PHP_SELF']);


$items = APP_MENU;
$menu = '';

foreach ($items as $file => $label) {
        $menu .= '<li><a href="' . ($file) . '" class="active">' . ($label) . '</a></li>';
   
}


echo <<<HTML
<header>
    <nav>
        <ul>
            {$menu}
        </ul>
    </nav>
</header>
HTML;