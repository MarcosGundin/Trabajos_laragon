<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();

// =====================================================================
// 1. LOGICA (todo el PHP arriba, el HTML abajo, como en history.php)
// =====================================================================

$error = '';
$todas = [];

// Leo las sesiones del usuario con readTrainings, igual que en history.php.
// Esa funcion ya filtra por usuario, asi que solo llegan SUS datos (criterio de la hoja).
// Si falla el fichero guardo el mensaje para enseñarlo.
try {
    $todas = readTrainings(FICHERO_ENTRENAMIENTOS, $_SESSION['user']['username']);
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Filtro por tipo (GET). Copiado de history.php: si el valor no es una clave de
// TIPOS_SESION (alguien ha tocado la URL) lo dejo vacio, que significa "todos".
$tipoFiltro = $_GET['tipo'] ?? '';
if (!is_string($tipoFiltro) || !array_key_exists($tipoFiltro, TIPOS_SESION)) {
    $tipoFiltro = '';
}

// El filtro se aplica ANTES de calcular nada, asi afecta a la tabla Y al porcentaje.
$sesiones = filterByType($todas, $tipoFiltro);
$records = recordsByType($sesiones);          // tabla ya ordenada por carga maxima
$porcentajeLesion = injuryPercentage($sesiones);

// =====================================================================
// 2. DESCARGA CSV (copiado de history.php, boton "Descargar mi historial")
// =====================================================================
// Esto tiene que estar ANTES de renderHeader(): las cabeceras HTTP (header()) solo se
// pueden mandar si todavia no ha salido NADA de HTML. En cuanto sale un byte, ya no se puede.
if (isset($_GET['descargar']) && $error === '') {
    // Estas dos cabeceras hacen que el navegador lo descargue como un csv
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="records.csv"');

    // php://output escribe directamente en la respuesta
    $salida = fopen('php://output', 'w');
    fwrite($salida, "\xEF\xBB\xBF"); // para que Excel lea bien las tildes
    fputcsv($salida, ['Tipo', 'Sesiones', 'Duración máx.', 'Carga máx.', 'RPE medio'], ';');

    // El csv lleva la MISMA tabla que se ve en pantalla ($records ya esta filtrado)
    foreach ($records as $fila) {
        fputcsv($salida, [
            TIPOS_SESION[$fila['type']] ?? $fila['type'],
            $fila['sessions'],
            $fila['max_duration'],
            $fila['max_load'],
            number_format($fila['avg_rpe'], 1, ',', '.'),
        ], ';');
    }
    fclose($salida);
    exit; // sin exit seguiria pintando el HTML dentro del csv
}

// =====================================================================
// 3. HTML
// =====================================================================
renderHeader();
renderNavbar('Navbar');
?>

<main>
    <h1>Récords personales</h1>

    <?php if ($error !== ''): ?>
        <ul class="errores">
            <li><?= e($error) ?></li>
        </ul>
    <?php else: ?>

        <!-- Filtro por GET: el select se genera con foreach sobre TIPOS_SESION y marca
             "selected" el tipo elegido para que se conserve al recargar -->
        <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="get">
            <label for="tipo">Filtrar por tipo de sesión: </label>
            <select name="tipo" id="tipo">
                <option value="">Todos</option>
                <?php foreach (TIPOS_SESION as $clave => $etiqueta): ?>
                    <option value="<?= e($clave) ?>" <?= $tipoFiltro === $clave ? 'selected' : '' ?>>
                        <?= e($etiqueta) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filtrar</button>
        </form>

        <?php if ($sesiones === []): ?>
            <!-- Sin sesiones (o sin sesiones de ese tipo): mensaje en vez de tabla vacia -->
            <p>No hay sesiones para mostrar.</p>
        <?php else: ?>
            <section class="zona-tabla">
                <!-- TABLA DINAMICA: cabecera fija + un <tr> por cada fila de $records (foreach).
                     Cada celda sale de una clave del array asociativo y pasa por e() -->
                <table>
                    <tr>
                        <th>Tipo</th>
                        <th>Sesiones</th>
                        <th>Duración máx.</th>
                        <th>Carga máx.</th>
                        <th>RPE medio</th>
                    </tr>
                    <?php foreach ($records as $fila): ?>
                        <tr>
                            <td><?= e(TIPOS_SESION[$fila['type']] ?? $fila['type']) ?></td>
                            <td><?= e($fila['sessions']) ?></td>
                            <td><?= e($fila['max_duration']) ?></td>
                            <td><?= e($fila['max_load']) ?></td>
                            <!-- number_format(valor, decimales, sep. decimal, sep. miles) -> 5,5 -->
                            <td><?= e(number_format($fila['avg_rpe'], 1, ',', '.')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>

                <p>Sesiones con lesión o molestia: <strong><?= e(number_format($porcentajeLesion, 1, ',', '.')) ?> %</strong></p>

                <!-- Boton de descarga. Es un formulario GET (como en history.php) y llevo el tipo
                     filtrado en un hidden para que el csv tenga la tabla que se esta viendo -->
                <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="get">
                    <input type="hidden" name="tipo" value="<?= e($tipoFiltro) ?>">
                    <button type="submit" name="descargar" value="1">Descargar CSV</button>
                </form>
            </section>
        <?php endif; ?>

    <?php endif; ?>
</main>

<?php renderFooter('Footer'); ?>
