<?php 
    declare(strict_types=1);

    // Datos generales de la aplicacion. pageTitle es el titulo que sale en la pestaña del
    // navegador y APP_OWNER el nombre del autor, que se muestra en el footer.
    const pageTitle = "Athelte Log";
    const APP_OWNER = "Marcos Gundin Navarro";

    // Menu de navegacion. La clave es el archivo al que lleva el enlace y el valor es el
    // texto que se ve. La navbar recorre este array con un foreach para crear los enlaces,
    // asi si quiero añadir una pagina solo tengo que añadirla aqui.
    // Dos menus segun el estado: uno sin sesion y otro con sesion iniciada
    const MENU_SIN_SESION = [
        'register.php' => 'Registro',
        'login.php' => 'Login',
    ];

    const MENU_CON_SESION = [
        'index.php' => 'Inicio',
        'training.php' => 'Nuevo entrenamiento',
        'history.php' => 'Historial',
        'preferences.php' => 'Preferencias',
        'inscripcion.php' => 'Inscripcion',
        'records.php' => 'Récords',
        'retos.php' => 'Retos',
        'panel.php' => 'Panel'
    ];
    
     // Cuanto viven las cookies: 30 dias, en segundos
    const VIDA_COOKIE = 60 * 60 * 24 * 30;

    // Opciones que se aceptan en las preferencias. La clave es lo que se guarda en
    // la cookie y el valor lo que se ve en pantalla. Las claves del tema son light y
    // dark porque despues forman la clase del body (theme-light / theme-dark).
    const OPCIONES_TEMA = [
        'light' => 'Claro',
        'dark' => 'Oscuro',
        'pink' => 'Rosa',
    ];

    const OPCIONES_UNIDAD = [
        'kg' => 'kg',
        'lb' => 'lb',
    ];
     // Tipos de sesion que se pueden elegir
    const TIPOS_SESION = [
        'tecnica' => 'Técnica',
        'fuerza' => 'Fuerza',
        'resistencia' => 'Resistencia',
        'competicion' => 'Competición',
        'recuperacion' => 'Recuperación',
    ];
      // Limites de los campos del formulario de entrenamientos
    const MINUTOS_MIN = 5;
    const MINUTOS_MAX = 360;
    const ESFUERZO_MIN = 1;
    const ESFUERZO_MAX = 10;
    const LIMITE_SENSACIONES = 200;

    //fichero donde se guardan los entrenamientos y su cabecera. La cabecera
    // la tengo en una constante para usarla al crear el fichero y para el CSV que se descarga.
    const FICHERO_ENTRENAMIENTOS = __DIR__ . '/../data/trainings.csv';
    const CABECERA_CSV = ['username', 'date', 'type', 'duration', 'rpe', 'notes', 'injury'];

    const CSRF_ACTIVADO = true;

    const SESION_SAMESITE = 'Lax';

    const USERS_FILE = __DIR__ . '/../data/users.csv';

    // ---- EJERCICIO 3: retos personales ----
    const FICHERO_RETOS = __DIR__ . '/../data/challenges.csv';
    const CABECERA_RETOS = ['id', 'username', 'title', 'target', 'status'];
    const RETO_TITULO_MIN = 4;
    const RETO_TITULO_MAX = 50;
    const RETO_OBJETIVO_MIN = 1;
    const RETO_OBJETIVO_MAX = 1000;

    // ---- EJERCICIO 4: panel personal ----
    // La clave es lo que se guarda en la cookie (y la clase CSS: panel-blue...), el valor lo que se ve.
    const OPCIONES_COLOR = [
        'blue' => 'Azul',
        'green' => 'Verde',
        'orange' => 'Naranja',
    ];
    const ALIAS_MIN = 2;
    const ALIAS_MAX = 15;
?>