<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();

// =====================================================================
// 1. LOGICA (misma estructura que preferences.php)
// =====================================================================

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // El token CSRF ya lo comprueba bootstrap.php en todos los POST.

    // Boton "Restablecer" (igual que en preferences.php): borro las cookies dandoles
    // una caducidad pasada con establecerCookie(), y pongo a cero el contador de SESION.
    if (isset($_POST['restablecer'])) {
        establecerCookie('panel_alias', '', time() - 3600);
        establecerCookie('panel_color', '', time() - 3600);
        establecerCookie('panel_visitas', '', time() - 3600);
        unset($_SESSION['panel_visitas_sesion']);

        // Redirijo: la cookie borrada no desaparece del navegador hasta la siguiente
        // peticion. Al volver por GET, la pagina cuenta 1 visita en los dos contadores.
        header('Location: panel.php?restablecido=1');
        exit;
    }

    // Boton "Guardar"
    $aliasElegido = obtenerTexto('alias');
    $colorElegido = obtenerTexto('color');

    // Valido en el servidor: el alias por longitud y el color contra OPCIONES_COLOR
    // (desde el navegador se puede cambiar el value de un select)
    if (!aliasValido($aliasElegido)) {
        $errores[] = 'El alias debe tener entre ' . ALIAS_MIN . ' y ' . ALIAS_MAX . ' caracteres.';
    }
    if (!array_key_exists($colorElegido, OPCIONES_COLOR)) {
        $errores[] = 'El color elegido no es válido.';
    }

    if ($errores === []) {
        // 30 dias, con path, httponly y samesite (los pone establecerCookie)
        $limite = time() + VIDA_COOKIE;
        establecerCookie('panel_alias', $aliasElegido, $limite);
        establecerCookie('panel_color', $colorElegido, $limite);

        // Recargo porque las cookies nuevas no llegan hasta la siguiente peticion
        header('Location: panel.php?guardado=1');
        exit;
    }
}

// Valores a mostrar. aliasDeCookie() y cookieOpcion() ignoran una cookie manipulada
// y devuelven el valor por defecto (el nombre del usuario y el color azul).
$alias = aliasDeCookie();
if ($alias === '') {
    $alias = $_SESSION['user']['name'];
}
$color = cookieOpcion('panel_color', OPCIONES_COLOR, 'blue');

// CONTADORES
// - De sesion: en $_SESSION. Se pierde al cerrar sesion (session_destroy en logout.php).
// - Totales: en una cookie de 30 dias. Se mantiene al cerrar sesion.
$visitasSesion = (int) ($_SESSION['panel_visitas_sesion'] ?? 0);
$visitasTotales = contadorDeCookie('panel_visitas');

// Solo cuento visita cuando se CARGA la pagina (GET); un POST con errores no es una visita nueva.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $visitasSesion++;
    $visitasTotales++;

    $_SESSION['panel_visitas_sesion'] = $visitasSesion;
    // Igual que sumarVisita(): guardo el total nuevo en la cookie, renovando los 30 dias
    establecerCookie('panel_visitas', (string) $visitasTotales, time() + VIDA_COOKIE);
}

// Si hay errores el formulario conserva lo que escribio el usuario; si no, lo guardado
$aliasForm = $errores !== [] ? $aliasElegido : $alias;
$colorForm = $errores !== [] ? $colorElegido : $color;

$aviso = '';
if (isset($_GET['guardado'])) {
    $aviso = 'Panel guardado durante 30 días.';
} elseif (isset($_GET['restablecido'])) {
    $aviso = 'Panel restablecido: se han borrado las cookies.';
}

// =====================================================================
// 2. HTML
// =====================================================================
renderHeader();
renderNavbar('Navbar');
?>

<main>
    <h1>Panel personal</h1>

    <?php if ($aviso !== ''): ?>
        <div class="exito"><p><?= e($aviso) ?></p></div>
    <?php endif; ?>

    <?php if ($errores !== []): ?>
        <ul class="errores">
            <?php foreach ($errores as $fallo): ?>
                <li><?= e($fallo) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- La clase CSS sale del color validado: panel-blue, panel-green o panel-orange
         (definidas en styles.css). Todo pasa por e(). -->
    <section class="panel-personal panel-<?= e($color) ?>">
        <h2>¡Hola, <?= e($alias) ?>!</h2>
        <p>Visitas en esta sesión: <strong><?= e($visitasSesion) ?></strong></p>
        <p>Visitas totales: <strong><?= e($visitasTotales) ?></strong></p>
    </section>

    <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="post" novalidate>
        <?= csrfField() ?>
        <p>
            <label for="alias">Alias (<?= e(ALIAS_MIN) ?>-<?= e(ALIAS_MAX) ?> caracteres): </label>
            <input type="text" name="alias" id="alias" value="<?= e($aliasForm) ?>">
        </p>
        <p>
            <label for="color">Color del panel: </label>
            <!-- Select generado con foreach sobre OPCIONES_COLOR (clave = lo que se guarda, valor = lo que se ve) -->
            <select name="color" id="color">
                <?php foreach (OPCIONES_COLOR as $clave => $etiqueta): ?>
                    <option value="<?= e($clave) ?>" <?= $colorForm === $clave ? 'selected' : '' ?>>
                        <?= e($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <div class="botones">
            <button type="submit" name="guardar">Guardar</button>
            <button type="submit" name="restablecer" class="boton-gris">Restablecer</button>
        </div>
    </form>
</main>

<?php renderFooter('Footer'); ?>
