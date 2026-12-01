<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();
$pdo     = get_pdo();

$errores = [];
$form = [
    'id_producto' => (string) ($_GET['producto'] ?? ''),
    'tipo'        => in_array($_GET['tipo'] ?? '', ['entrada', 'salida'], true) ? $_GET['tipo'] : 'salida',
    'cantidad'    => '',
    'observacion' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad invalido. Recarga la pagina e intenta otra vez.';
    } else {
        $form = [
            'id_producto' => (string) ($_POST['id_producto'] ?? ''),
            'tipo'        => (string) ($_POST['tipo'] ?? 'salida'),
            'cantidad'    => trim((string) ($_POST['cantidad'] ?? '')),
            'observacion' => trim((string) ($_POST['observacion'] ?? '')),
        ];

        $res = registrar_movimiento(
            $pdo,
            (int) $form['id_producto'],
            $form['tipo'],
            $form['cantidad'],
            $form['observacion'],
            (int) $usuario['id_usuario']
        );

        if ($res['ok']) {
            $verbo = $res['tipo'] === 'entrada' ? 'Entrada' : 'Salida';
            $msg = "{$verbo} de {$res['cantidad']} u. registrada para {$res['codigo']} ({$res['nombre']}). "
                 . "Stock actualizado: {$res['stock_anterior']} -> {$res['stock_nuevo']} u.";

            if ($res['alerta_bajo']) {
                $msg .= " ALERTA: el stock quedo bajo el minimo ({$res['stock_minimo']} u.).";
            }

            set_flash(
                $res['alerta_bajo'] ? 'warning' : 'success',
                $msg,
                [
                    'toast_titulo'  => $res['alerta_bajo'] ? 'Alerta de Stock Bajo' : 'Stock Actualizado',
                    'toast_detalle' => "{$res['codigo']}: {$res['stock_anterior']} → {$res['stock_nuevo']} u. (minimo {$res['stock_minimo']})",
                    'alerta_bajo'   => $res['alerta_bajo'],
                ]
            );
            redirect('movimientos.php');
        }

        $errores = $res['errores'];
    }
}

$productosActivos = buscar_productos($pdo, ['estado' => 'activos']);
$todosProductos   = buscar_productos($pdo, ['estado' => 'todos']);

$filtroTipo = (string) ($_GET['filtro_tipo'] ?? '');
$filtroProd = (string) ($_GET['filtro_producto'] ?? '');

$movimientos = listar_movimientos($pdo, [
    'tipo'     => $filtroTipo,
    'producto' => $filtroProd,
]);

$tituloPagina = 'Movimientos de inventario';
$paginaActual = 'movimientos';
require __DIR__ . '/views/partials/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Movimientos de Existencias</h1>
        <p class="text-body-secondary mb-0">
            Registra entradas y salidas con actualizacion automatica del stock y trazabilidad por usuario.
        </p>
    </div>
    <a href="productos.php" class="btn btn-outline-secondary">
        <i class="bi bi-box-seam me-1"></i>Ver catalogo
    </a>
</div>

<div class="row g-4">
    <!-- Formulario de registro de movimiento -->
    <div class="col-lg-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-body py-3">
                <h2 class="h6 fw-bold mb-0">
                    <i class="bi bi-arrow-left-right text-primary me-1"></i>Registrar Entrada / Salida
                </h2>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger small" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-shield-x me-1"></i>Validacion del servidor:</div>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errores as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="movimientos.php" id="formMovimiento" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="id_producto" class="form-label fw-semibold">Producto activo *</label>
                        <select class="form-select" id="id_producto" name="id_producto" required>
                            <option value="">Selecciona un producto...</option>
                            <?php foreach ($productosActivos as $p): ?>
                                <option value="<?= (int) $p['id_producto'] ?>"
                                        data-stock="<?= (int) $p['stock_actual'] ?>"
                                        data-minimo="<?= (int) $p['stock_minimo'] ?>"
                                    <?= (string) $p['id_producto'] === $form['id_producto'] ? 'selected' : '' ?>>
                                    [<?= e($p['codigo']) ?>] <?= e($p['nombre']) ?> (Stock: <?= (int) $p['stock_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Selecciona un producto activo.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="tipo" class="form-label fw-semibold">Tipo *</label>
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="entrada" <?= $form['tipo'] === 'entrada' ? 'selected' : '' ?>>Entrada (+)</option>
                                <option value="salida"  <?= $form['tipo'] === 'salida'  ? 'selected' : '' ?>>Salida (-)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="cantidad" class="form-label fw-semibold">Cantidad *</label>
                            <input type="number" class="form-control" id="cantidad" name="cantidad"
                                   value="<?= e($form['cantidad']) ?>"
                                   min="1" step="1" placeholder="Ej. 5" required>
                            <div class="invalid-feedback">Ingresa un entero mayor que cero.</div>
                        </div>
                    </div>

                    <!-- Vista previa dinamica del stock resultante -->
                    <div id="tsStockPreview" class="alert alert-info py-2 px-3 small d-none mb-3" role="status">
                        <span id="tsStockPreviewText"></span>
                    </div>

                    <div class="mb-3">
                        <label for="observacion" class="form-label fw-semibold">Observacion / Motivo</label>
                        <input type="text" class="form-control" id="observacion" name="observacion"
                               value="<?= e($form['observacion']) ?>"
                               maxlength="255" placeholder="Ej. Venta mostrador, reposicion proveedor...">
                    </div>

                    <div class="small text-body-secondary mb-3">
                        <i class="bi bi-person-check me-1"></i>Responsable registrado automaticamente:
                        <strong><?= e($usuario['nombre']) ?></strong>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Confirmar movimiento
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Historial de movimientos -->
    <div class="col-lg-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-body py-3">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-journal-text text-primary me-1"></i>Historial de Movimientos (Kardex)
                    </h2>
                    <form method="get" action="movimientos.php" class="d-flex gap-2">
                        <select name="filtro_tipo" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos los tipos</option>
                            <option value="entrada" <?= $filtroTipo === 'entrada' ? 'selected' : '' ?>>Solo entradas</option>
                            <option value="salida"  <?= $filtroTipo === 'salida'  ? 'selected' : '' ?>>Solo salidas</option>
                        </select>
                        <select name="filtro_producto" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Todos los productos</option>
                            <?php foreach ($todosProductos as $prod): ?>
                                <option value="<?= (int) $prod['id_producto'] ?>"
                                    <?= (string) $prod['id_producto'] === $filtroProd ? 'selected' : '' ?>>
                                    <?= e($prod['codigo']) ?> - <?= e($prod['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <div class="card-body p-0">
                <?php if (empty($movimientos)): ?>
                    <div class="p-4 text-center text-body-secondary">No hay movimientos para mostrar.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Producto</th>
                                    <th>Tipo</th>
                                    <th class="text-center">Stock</th>
                                    <th>Responsable / Obs.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($movimientos as $m): ?>
                                    <?php $esEntrada = $m['tipo'] === 'entrada'; ?>
                                    <tr>
                                        <td class="small text-nowrap"><?= e(date('d/m/Y H:i', strtotime($m['fecha_hora']))) ?></td>
                                        <td>
                                            <span class="badge text-bg-dark ts-code-pill"><?= e($m['producto_codigo']) ?></span>
                                            <div class="small fw-semibold"><?= e($m['producto_nombre']) ?></div>
                                        </td>
                                        <td class="text-nowrap">
                                            <span class="badge <?= $esEntrada ? 'text-bg-success' : 'text-bg-warning' ?>">
                                                <?= $esEntrada ? '+' . (int) $m['cantidad'] . ' Entrada' : '-' . (int) $m['cantidad'] . ' Salida' ?>
                                            </span>
                                        </td>
                                        <td class="text-center small text-nowrap">
                                            <?= (int) $m['stock_anterior'] ?> &rarr; <strong><?= (int) $m['stock_resultante'] ?></strong>
                                        </td>
                                        <td class="small">
                                            <div class="fw-semibold"><?= e($m['usuario_nombre']) ?></div>
                                            <div class="text-body-secondary"><?= e($m['observacion']) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
