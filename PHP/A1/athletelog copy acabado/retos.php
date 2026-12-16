<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();

// =====================================================================
// 1. LOGICA
// =====================================================================

$username = $_SESSION['user']['username'];
$errores = [];
$datosForm = ['title' => '', 'target' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // El token CSRF ya lo comprueba bootstrap.php en TODOS los POST (si falla, 403 y exit),
    // asi que las tres acciones (alta, completar, eliminar) quedan protegidas.
    // Los tres formularios mandan un campo oculto "accion" para saber cual es.
    $accion = obtenerTexto('accion');

    if ($accion === 'add') {
        // ---------- ALTA (misma estructura que training.php: recoger, validar, guardar) ----------
        $datosForm = [
            'title' => obtenerTexto('title'),
            'target' => obtenerTexto('target'),
        ];

        // Titulo: entre 4 y 50 caracteres (mb_strlen cuenta bien las tildes)
        $largo = mb_strlen($datosForm['title']);
        if ($largo < RETO_TITULO_MIN || $largo > RETO_TITULO_MAX) {
            $errores[] = 'El título debe tener entre ' . RETO_TITULO_MIN . ' y ' . RETO_TITULO_MAX . ' caracteres.';
        }

        // Objetivo: entero entre 1 y 1000 (filter_var igual que la duracion en validateTraining).
        // Devuelve el numero ya convertido a int, o false si no vale.
        $objetivo = filter_var($datosForm['target'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => RETO_OBJETIVO_MIN, 'max_range' => RETO_OBJETIVO_MAX],
        ]);
        if ($objetivo === false) {
            $errores[] = 'El objetivo debe ser un entero entre ' . RETO_OBJETIVO_MIN . ' y ' . RETO_OBJETIVO_MAX . ' repeticiones.';
        }

        if ($errores === []) {
            $guardado = addChallenge(FICHERO_RETOS, [
                'id' => bin2hex(random_bytes(4)), // 4 bytes aleatorios -> 8 caracteres hex
                'username' => $username,          // SIEMPRE el de la sesion, nunca el del formulario
                'title' => $datosForm['title'],
                'target' => $objetivo,
                'status' => 'pending',            // estado inicial
            ]);

            if ($guardado) {
                // Mensaje de un solo uso + redireccion para que F5 no repita el alta
                $_SESSION['flash'] = 'Reto creado.';
                header('Location: retos.php');
                exit;
            }
            $errores[] = 'No se ha podido guardar el reto.';
        }
    } elseif ($accion === 'complete' || $accion === 'delete') {
        // ---------- COMPLETAR / ELIMINAR (como delete.php: el id llega por POST) ----------
        $id = obtenerTexto('id');

        // El id lo genero yo con bin2hex(random_bytes(4)): son 8 caracteres hexadecimales.
        // Si no tiene ese formato, alguien ha tocado el formulario.
        if (preg_match('/^[0-9a-f]{8}$/', $id) !== 1) {
            $errores[] = 'Identificador de reto no válido.';
        } elseif (!changeChallenge(FICHERO_RETOS, $id, $username, $accion)) {
            // changeChallenge devuelve false si el reto no existe o NO ES DEL USUARIO.
            // La comprobacion del propietario se hace en el servidor, dentro de esa funcion.
            $errores[] = 'No se ha podido modificar el reto (no existe o no es tuyo).';
        } else {
            $_SESSION['flash'] = $accion === 'delete' ? 'Reto eliminado.' : 'Reto completado.';
            header('Location: retos.php');
            exit;
        }
    } else {
        $errores[] = 'Acción no válida.';
    }
}

// Mensaje de un solo uso: lo leo y lo borro (igual que $_SESSION['missatge'] en inscripcion.php)
$mensaje = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Leo los retos del usuario (readChallenges ya filtra por usuario)
$retos = [];
try {
    $retos = readChallenges(FICHERO_RETOS, $username);
} catch (Exception $e) {
    $errores[] = $e->getMessage();
}

// Contadores de pendientes y completados
$cuenta = countChallenges($retos);

// =====================================================================
// 2. HTML
// =====================================================================
renderHeader();
renderNavbar('Navbar');
?>

<main>
    <h1>Mis retos</h1>

    <?php if ($mensaje !== ''): ?>
        <div class="exito"><p><?= e($mensaje) ?></p></div>
    <?php endif; ?>

    <?php if ($errores !== []): ?>
        <ul class="errores">
            <?php foreach ($errores as $fallo): ?>
                <li><?= e($fallo) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <!-- Formulario de alta: csrfField() mete el token, y value="" conserva lo escrito si hay errores -->
    <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="post" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="accion" value="add">
        <p>
            <label for="title">Título (<?= e(RETO_TITULO_MIN) ?>-<?= e(RETO_TITULO_MAX) ?> caracteres): </label>
            <input type="text" name="title" id="title" value="<?= e($datosForm['title']) ?>">
        </p>
        <p>
            <label for="target">Objetivo en repeticiones (<?= e(RETO_OBJETIVO_MIN) ?>-<?= e(RETO_OBJETIVO_MAX) ?>): </label>
            <input type="number" name="target" id="target" value="<?= e($datosForm['target']) ?>">
        </p>
        <button type="submit">Crear reto</button>
    </form>

    <section class="zona-tabla">
        <h2>Retos</h2>
        <p>Pendientes: <strong><?= e($cuenta['pending']) ?></strong> · Completados: <strong><?= e($cuenta['done']) ?></strong></p>

        <?php if ($retos === []): ?>
            <p>Todavía no tienes retos.</p>
        <?php else: ?>
            <!-- TABLA DINAMICA: un <tr> por reto con foreach. Cada fila lleva sus propios
                 formularios, con su token CSRF y el id del reto en un hidden (como delete.php en history.php) -->
            <table>
                <tr>
                    <th>Título</th>
                    <th>Objetivo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                <?php foreach ($retos as $reto): ?>
                    <tr>
                        <td><?= e($reto['title']) ?></td>
                        <td><?= e($reto['target']) ?> rep.</td>
                        <td><?= e($reto['status'] === 'done' ? 'Completado' : 'Pendiente') ?></td>
                        <td>
                            <!-- Completar: solo se pinta si el reto esta pendiente -->
                            <?php if ($reto['status'] === 'pending'): ?>
                                <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="post" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="accion" value="complete">
                                    <input type="hidden" name="id" value="<?= e($reto['id']) ?>">
                                    <button type="submit">Completar</button>
                                </form>
                            <?php endif; ?>
                            <!-- Eliminar: lo tienen todos los retos -->
                            <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="post" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="delete">
                                <input type="hidden" name="id" value="<?= e($reto['id']) ?>">
                                <button type="submit" class="boton-gris">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>
</main>

<?php renderFooter('Footer'); ?>
