<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();
/** @var array $competitions Definida en includes/data.php */
/** @var array $categories Definida en includes/data.php */
/** @var array $extras Definida en includes/data.php */
if (!isset($_SESSION['inscriptions'])) {
    $_SESSION['inscriptions'] = [];
}
const DORSAL_MIN = 2;
const DORSAL_MAX = 15;
$datosInscripcion = [
    'competicion' => '',
    'categoria' => '',
    'extras' => [],
    'dorsal' => ''
];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datosInscripcion = [
    'competicion' => obtenerTexto('competicion'),
    'categoria' => obtenerTexto('categoria'),
    'extras' => $_POST['extras'] ?? [],
    'dorsal' => obtenerTexto('dorsal')
    ];

if ($datosInscripcion['competicion'] === '') {
    $errores[] = 'La competicion es obligatoria';
}
if ($datosInscripcion['categoria'] === '') {
    $errores[] = 'La categoria es obligatoria';
}
if ($datosInscripcion['dorsal'] === '') {
    $errores[] = 'El dorsal es obligatorio';
}elseif (mb_strlen($datosInscripcion['dorsal']) < DORSAL_MIN || mb_strlen($datosInscripcion['dorsal']) > DORSAL_MAX) {
    $errores[] = 'El nombre debe tener entre ' . DORSAL_MIN . ' y ' . DORSAL_MAX . ' caracteres.';
}

if ($errores === []) {
    $_SESSION['inscriptions'][] = [
            'competicio' => $datosInscripcion['competicion'],
            'categoria' => $datosInscripcion['categoria'],
            'extras' => $datosInscripcion['extras'],
            'dorsal' => $datosInscripcion['dorsal']
        ];

        $_SESSION['missatge'] = "Inscripció completada correctament!";

        header('Location: ' . $_SERVER['SCRIPT_NAME']);
        exit;
    }
}
$missatge = $_SESSION['missatge'] ?? '';
unset($_SESSION['missatge']);

renderHeader('Nueva Competicion');
renderNavbar('Navbar');
?>
<main>
    <h1>
        Nueva Competicion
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
        <label for="competicion">Competicion: </label>
        <select name="competicion" id="competicion" required>
            <option value="">Seleciona una competicion</option>
            <?php foreach ($competitions as $competition => $precio): ?>
                <option value="<?= e($competition) ?>" <?= $datosInscripcion['competicion'] === $competition ? 'selected' : '' ?>>
                    <?= e($competition), e(" (" . $precio . ")")?>
                </option>
            <?php endforeach; ?>
        </select>
        <fieldset>
            <legend>Seleciona la categoria en la que participas: </legend>
            <?php foreach ($categories as $categoria => $descuento): ?>
                <label>
                    <input type="radio" name="categoria" id="categoria" required value="<?= e($categoria) ?>" <?= $datosInscripcion['categoria'] === $categoria ? 'checked' : '' ?>>
                    <?= e($categoria), e(" (" . $descuento . ")") ?>
                </label>
            <?php endforeach ?>
        </fieldset>
        <fieldset>
            <legend>Seleciona los extras que vas a querer: </legend>
            <?php foreach ($extras as $extra => $precio): ?>
                <label>
                    <input type="checkbox" name="extras[]" id="extras" value="<?= e($extra) ?>" <?= in_array($extra, $datosInscripcion['extras']) ? 'checked' : '' ?>>
                    <?= e($extra), e(" (" . $precio . ")") ?>
                </label>
            <?php endforeach ?>
        </fieldset>
        <label>Escribe el nombre de tu dorsal:
            <input type="text" name="dorsal" id="dorsal" minlength="<?= e(DORSAL_MIN) ?>" maxlength="<?= e(DORSAL_MAX) ?>" required
                value="<?= e($datosInscripcion['dorsal']) ?>">
        </label>
        <button type="submit">Inscribirse a la competicion</button>
    </form><br>

    <?php if (!empty($_SESSION['inscriptions'])): ?>

        <h2>Competiciones: </h2>

    <?php $totalGeneral = 0; ?>

    <table border="1">
        <tr>
            <th>Competición</th>
            <th>Categoría</th>
            <th>Extras</th>
            <th>Dorsal</th>
            <th>Precio</th>
        </tr>

        <?php foreach ($_SESSION['inscriptions'] as $inscription): ?>

            <?php
                $precioBase = (float) str_replace('€', '', $competitions[$inscription['competicio']]);

                $descuento = (int) str_replace('%', '', $categories[$inscription['categoria']]);

                $preciosExtras = [];

                foreach ($inscription['extras'] as $extra) {
                    $preciosExtras[] = (float) str_replace('€', '', $extras[$extra]);
                }

                $precio = calculatePrice($precioBase, $descuento, $preciosExtras);

                $totalGeneral += $precio;
            ?>

            <tr>
                <td><?= e($inscription['competicio']) ?></td>
                <td><?= e($inscription['categoria']) ?></td>
                <td><?= e(implode(', ', $inscription['extras'])) ?></td>
                <td><?= e($inscription['dorsal']) ?></td>
                <td><?= number_format($precio, 2) ?> €</td>
            </tr>

        <?php endforeach; ?>

        <tr>
            <th colspan="4">TOTAL GENERAL</th>
            <th><?= number_format($totalGeneral, 2) ?> €</th>
        </tr>
    </table>

<?php endif; ?>

</main>

<?php renderFooter('Footer'); ?>