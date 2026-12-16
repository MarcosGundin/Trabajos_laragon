<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();
/** @var array $sports Definida en includes/data.php */
/** @var array $gearStates Definida en includes/data.php */

if (!isset($_SESSION['favorites'])) {
    $_SESSION['favorites'] = [];
}

$favorites = [
    'deporte' => '',
];

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $favorites = [
    'deporte' => obtenerTexto('deporte'),
];
}

if ($favorites['deporte'] === '') {
    $errores[] = 'El campo deporte es obligatorio';
}elseif (in_array(($favorites['deporte']), $sports)) {
    $errores[] = 'El deporte elegido no es valido';
}
if ($errores === []) {
    $guardado = escribir_csv('data/favorites.csv', [
            $_SESSION['user']['username'],
            $favorites['deporte'],
        ]);
        if ($guardado) {
            // Recargo la pagina para que F5 no vuelva a guardar el mismo entrenamiento
            $_SESSION['missatge'] = "Mochila de competicion anyadida correctamente";
            header('Location: favorites.php?guardado=1');
            exit;
        }

        $fallos[] = 'No hemos podido guardar el entrenamiento, prueba otra vez mas tarde.';
    }

$deportesfavoritos = [];
try {
    $deportesfavoritos = readTrainings('data/favorite.csv', $_SESSION['user']['username']);
} catch (Exception $e) {
    $errores[] = $e->getMessage();
}
$resumen = resumenEntrenamientos($deportesfavoritos);

$missatge = $_SESSION['missatge'] ?? '';
unset($_SESSION['missatge']);

renderHeader('Deportes favoritos');
renderNavbar('Navbar');
?>
<main>
    <h1>
        Deportes Favoritos
    </h1>

    <?php if ($missatge !== ''): ?>
        <div class="exito">
            <p><?= e($missatge) ?></p>
        </div>
    <?php endif; ?>

    <?php if ($errores !== []): ?>
        <ul class="errores">
            <?php foreach ($errores as $fallo): ?>
                <li><?= e($fallo) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form action="<?= e($_SERVER['SCRIPT_NAME']) ?>" method="post" novalidate>
        <?= csrfField() ?>
        <select name="deporte" id="deporte" required>
            <option value="">Seleciona el tipo de material</option>
            <?php foreach ($sports as $deporte => $nombre): ?>
                <option value="<?= e($deporte) ?>" <?= $favorites['deporte'] === $nombre ? 'selected' : '' ?>>
                    <?= e($deporte) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Guarda el deporte en favorito</button>
    </form><br>

    <section class="zona-tabla">
        <h2>Entrenamientos registrados</h2>

        <?php if ($deportesfavoritos === []): ?>
            <p>Todavía no has registrado ningún deporte como favorito.</p>
        <?php else: ?>
            <?= renderTablaSesiones($deportesfavoritos) ?>
            <h2>Deportes favoritos:</h2>
            <div class="panel-resumen">
                <div class="dato">
                    <span class="dato-numero"><?= e($favorites['deporte']) ?></span>
                    <span class="dato-texto">Sesiones</span>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>
