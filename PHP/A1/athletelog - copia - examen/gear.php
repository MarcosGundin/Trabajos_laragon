<?php 
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

requireLogin();
/** @var array $gearTypes Definida en includes/data.php */
/** @var array $gearStates Definida en includes/data.php */

if (!isset($_SESSION['gears'])) {
    $_SESSION['gears'] = [];
}

const MATERIAL_MIN = 3;
const MATERIAL_MAX = 40;

const CANTIDAD_MIN = 1;
const CANTIDAD_MAX = 20;

const PESO_MIN = 0;
const PESO_MAX = 50;

$datosGear = [
    'material' => '',
    'tipo' => '',
    'estado' => '',
    'cantidad' => '',
    'peso' => ''
];

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datosGear = [
    'material' => obtenerTexto('material'),
    'tipo' => obtenerTexto('tipo'),
    'estado' => obtenerTexto('estado'),
    'cantidad' => filter_var(obtenerTexto('cantidad'), FILTER_VALIDATE_INT, [
             'options' => ['min_range' => CANTIDAD_MIN, 'max_range' => CANTIDAD_MAX],]),
    'peso' => filter_var(obtenerTexto('peso'), FILTER_VALIDATE_INT, [
             'options' => ['min_range' => PESO_MIN, 'max_range' => PESO_MAX],]),
    ];

if ($datosGear['material'] === '') {
    $errores[] = 'El campo material es obligatorio';
}elseif (mb_strlen($datosGear['material']) < MATERIAL_MIN || mb_strlen($datosGear['material']) > MATERIAL_MAX) {
    $errores[] = 'El nombre debe tener entre ' . MATERIAL_MIN . ' y ' . MATERIAL_MAX . ' caracteres.';
    }
if ($datosGear['tipo'] === '') {
    $errores[] = 'El campo tipo es obligatorio';
}elseif (in_array(($datosGear['tipo']), $gearTypes)) {
    $errores[] = 'El tipo elegido no es valido';
}
if ($datosGear['estado'] === '') {
    $errores[] = 'El estado es obligatorio';
}
if ($datosGear['cantidad'] === null) {
    $errores[] = 'El campo cantidad es obligatorio';
}elseif ($datosGear['cantidad'] === false) {
    $errores[] = 'La cantidad debe estar entre ' . CANTIDAD_MIN . ' y ' . CANTIDAD_MAX . ' unidades.';
    }
if ($datosGear['peso'] === null) {
    $errores[] = 'El campo peso es obligatorio';
}elseif ($datosGear['peso'] === false) {
    $errores[] = 'El peso debe tener entre ' . PESO_MIN . ' y ' . PESO_MAX . ' unidades.';
    }

if ($errores === []) {
    $_SESSION['gears'][] = [
            'material' => $datosGear['material'],
            'tipo' => $datosGear['tipo'],
            'estado' => $datosGear['estado'],
            'cantidad' => (int) $datosGear['cantidad'],
            'peso' => (int) $datosGear['peso']
        ];

        $_SESSION['missatge'] = "Mochila de competicion anyadida correctamente";

        header('Location: ' . $_SERVER['SCRIPT_NAME']);
        exit;
    }
}
$missatge = $_SESSION['missatge'] ?? '';
unset($_SESSION['missatge']);

renderHeader('Mochila de competicion');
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
        <label for="material">Escribe el nombre de tu material:
            <input type="text" name="material" id="material" minlength="<?= e(MATERIAL_MIN) ?>" maxlength="<?= e(MATERIAL_MAX) ?>" required
                value="<?= e($datosGear['material']) ?>">
        </label>
        <select name="tipo" id="tipo" required>
            <option value="">Seleciona el tipo de material</option>
            <?php foreach ($gearTypes as $tipo => $objeto): ?>
                <option value="<?= e($tipo) ?>" <?= $datosGear['tipo'] === $tipo ? 'selected' : '' ?>>
                    <?= e($objeto) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <fieldset>
            <legend>Seleciona el estado del material: </legend>
            <?php foreach ($gearStates as $estados => $estado): ?>
                <label>
                    <input type="radio" name="estado" id="estado" required value="<?= e($estados) ?>" <?= $datosGear['estado'] === $estados ? 'checked' : '' ?>>
                    <?= e($estado) ?>
                </label>
            <?php endforeach ?>
        </fieldset>
        <label>Escribe la cantidad:
            <input type="number" name="cantidad" id="cantidad" minlength="<?= e(CANTIDAD_MIN) ?>" maxlength="<?= e(CANTIDAD_MAX) ?>" required
                value="<?= $datosGear['cantidad'] ?>">
        </label>
        <label>Escribe el peso en (kg):
            <input type="number" name="peso" id="peso" minlength="<?= e(PESO_MIN) ?>" maxlength="<?= e(PESO_MAX) ?>" required
                value="<?= $datosGear['peso'] ?>">
        </label>
        <button type="submit">Guarda el material</button>
    </form><br>

    <?php if (!empty($_SESSION['gears'])): ?>

        <h2>Mochila: </h2>

    <?php $pesoTotalGeneral = 0; ?>
    
    <table border="1">
        <tr>
            <th>Material</th>
            <th>Tipo</th>
            <th>Estado</th>
            <th>Cantidad</th>
            <th>Peso</th>
        </tr>
        
        <?php foreach ($_SESSION['gears'] as $gears): ?>

            <?php
                $pesoTotal = totalWeight($gears);

                $pesoTotalGeneral += $pesoTotal;
            ?>

            <tr>
                <td><?= e($gears['material']) ?></td>
                <td><?= e($gears['tipo']) ?></td>
                <td><?= e($gears['estado']) ?></td>
                <td><?= e($gears['cantidad']) ?></td>
                <td><?= e($gears['peso']) ?> (Kg)</td>
                <td><?= e(number_format($pesoTotal, 2)) ?> (Kg)</td>
            </tr>

        <?php endforeach; ?>

        <tr>
            <th colspan="4">PESO TOTAL GENERAL</th>
            <th><?= e(number_format($pesoTotalGeneral, 2)) ?> Kg</th>
        </tr>
    </table>

<?php endif; ?>

</main>

<?php renderFooter('Footer'); ?>
