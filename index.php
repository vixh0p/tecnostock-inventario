<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();
$pdo     = get_pdo();
$resumen = obtener_resumen_dashboard($pdo);

$activos = max(1, $resumen['productos_activos']);
$saludables = max(0, $resumen['productos_activos'] - $resumen['stock_bajo']);
$porcentajeSalud = $resumen['productos_activos'] > 0
    ? (int) round(($saludables / $activos) * 100)
    : 100;

$maxUnidadesCat = 1;
foreach ($resumen['por_categoria'] as $catRow) {
    $maxUnidadesCat = max($maxUnidadesCat, (int) $catRow['unidades']);
}

$tituloPagina = 'Centro de Control';
$paginaActual = 'dashboard';
require __DIR__ . '/views/partials/header.php';
?>

<!-- Hero Cyber-Neon -->
<section class="ts-hero mb-4">
    <div class="row align-items-center g-4 position-relative" style="z-index: 2;">
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="ts-status-pill">
                    <span class="ts-live-dot"></span>
                    Sistema en linea · Bodega Central
                </span>
                <span class="badge rounded-pill font-mono text-info border border-info border-opacity-25 bg-black bg-opacity-25 px-3 py-2">
                    <i class="bi bi-clock me-1"></i><?= e(date('d/m/Y · H:i')) ?>
                </span>
            </div>
            <h1 class="display-6 fw-bold text-white mb-2" style="letter-spacing:-0.02em;">
                Hola, <span class="ts-brand-text"><?= e($usuario['nombre']) ?></span>
            </h1>
            <p class="text-light text-opacity-75 mb-4" style="max-width: 560px;">
                Monitorea el stock real de TecnoStock en tiempo real, detecta quiebres al instante y registra entradas o salidas con trazabilidad completa.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="producto_form.php" class="btn btn-neon rounded-pill px-4">
                    <i class="bi bi-plus-lg me-1"></i>Nuevo producto
                </a>
                <a href="movimientos.php" class="btn btn-neon-outline rounded-pill px-4">
                    <i class="bi bi-lightning-charge-fill me-1"></i>Registrar movimiento
                </a>
                <?php if ($resumen['stock_bajo'] > 0): ?>
                    <a href="productos.php?solo_critico=1" class="btn btn-danger rounded-pill px-4 shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Atender <?= $resumen['stock_bajo'] ?> alerta(s)
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Medidor de Salud del Inventario -->
        <div class="col-lg-5">
            <div class="p-4 rounded-4 border border-info border-opacity-25 bg-black bg-opacity-25">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <div>
                        <div class="small text-uppercase font-mono text-info fw-semibold">Salud del catalogo</div>
                        <div class="small text-light text-opacity-75">
                            <?= $saludables ?> de <?= $resumen['productos_activos'] ?> productos sobre minimo
                        </div>
                    </div>
                    <div class="display-6 fw-bold font-mono <?= $porcentajeSalud >= 80 ? 'text-info' : 'text-warning' ?>">
                        <?= $porcentajeSalud ?>%
                    </div>
                </div>
                <div class="progress ts-progress mb-3">
                    <div class="progress-bar <?= $porcentajeSalud >= 75 ? 'ts-progress-bar-health' : 'ts-progress-bar-danger' ?>"
                         role="progressbar"
                         style="width: <?= $porcentajeSalud ?>%;"
                         aria-valuenow="<?= $porcentajeSalud ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="row g-2 text-center font-mono small">
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-white bg-opacity-10">
                            <div class="text-info fw-bold fs-6"><?= $resumen['unidades_totales'] ?></div>
                            <div class="text-light text-opacity-75" style="font-size:0.7rem;">UNIDADES</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-white bg-opacity-10">
                            <div class="text-danger fw-bold fs-6"><?= $resumen['stock_bajo'] ?></div>
                            <div class="text-light text-opacity-75" style="font-size:0.7rem;">CRITICOS</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-white bg-opacity-10">
                            <div class="text-warning fw-bold fs-6"><?= $resumen['movimientos_hoy'] ?></div>
                            <div class="text-light text-opacity-75" style="font-size:0.7rem;">MOV. HOY</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tarjetas KPI Neon -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase font-mono">Productos activos</div>
                    <div class="fs-2 fw-bold mt-1"><?= $resumen['productos_activos'] ?></div>
                    <div class="small text-body-secondary">
                        <?= $resumen['unidades_totales'] ?> u. en bodega
                    </div>
                </div>
                <div class="ts-kpi-icon ts-icon-cyan">
                    <i class="bi bi-box-seam-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card ts-kpi-danger h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase font-mono">Stock critico</div>
                    <div class="fs-2 fw-bold mt-1 <?= $resumen['stock_bajo'] > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= $resumen['stock_bajo'] ?>
                    </div>
                    <a href="productos.php?solo_critico=1" class="small text-decoration-none fw-semibold text-danger">
                        Filtrar criticos <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="ts-kpi-icon ts-icon-danger">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card ts-kpi-emerald h-100">
            <div class="card-body d-flex align-items-center justify-content-between gap-2 p-4">
                <div class="min-w-0">
                    <div class="text-body-secondary small fw-semibold text-uppercase font-mono">Valorizacion</div>
                    <div class="fs-4 fw-bold mt-1 font-mono text-nowrap"><?= e(formato_clp($resumen['valor_inventario'])) ?></div>
                    <div class="small text-body-secondary">
                        Inventario activo total
                    </div>
                </div>
                <div class="ts-kpi-icon ts-icon-emerald flex-shrink-0">
                    <i class="bi bi-currency-dollar"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card ts-kpi-purple h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-4">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase font-mono">Trazabilidad</div>
                    <div class="fs-2 fw-bold mt-1"><?= $resumen['movimientos_hoy'] ?></div>
                    <div class="small text-body-secondary">
                        <?= $resumen['productos_inactivos'] ?> inactivo(s) resguardados
                    </div>
                </div>
                <div class="ts-kpi-icon ts-icon-purple">
                    <i class="bi bi-activity"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Zona de Alertas + Distribucion por Categoria -->
<div class="row g-4 mb-4">
    <!-- Productos criticos -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-exclamation text-danger fs-5"></i>
                    Alertas de Reposicion Inmediata
                </h2>
                <span class="badge rounded-pill text-bg-danger ts-pulse-badge">
                    <?= count($resumen['productos_criticos']) ?> alerta(s)
                </span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($resumen['productos_criticos'])): ?>
                    <div class="p-5 text-center text-body-secondary">
                        <i class="bi bi-check-circle-fill text-success fs-1 d-block mb-2"></i>
                        Todo el catalogo activo esta sobre su stock minimo.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Producto</th>
                                    <th class="text-center">Disponible / Min.</th>
                                    <th class="text-end pe-4">Reposicion</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($resumen['productos_criticos'] as $item): ?>
                                    <tr class="ts-row-low-stock">
                                        <td class="ps-4 py-3">
                                            <span class="badge ts-code-pill me-1"><?= e($item['codigo']) ?></span>
                                            <span class="fw-semibold"><?= e($item['nombre']) ?></span>
                                            <div class="small text-body-secondary mt-1"><?= e($item['categoria']) ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge text-bg-danger fs-6 font-mono"><?= (int) $item['stock_actual'] ?></span>
                                            <span class="text-body-secondary small font-mono">/ <?= (int) $item['stock_minimo'] ?></span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="movimientos.php?producto=<?= (int) $item['id_producto'] ?>&tipo=entrada"
                                               class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                <i class="bi bi-plus-circle-fill me-1"></i>Reponer
                                            </a>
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

    <!-- Distribucion Neon por Categoria -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-steps text-info fs-5"></i>
                    Existencias por Categoria
                </h2>
                <a href="categorias.php" class="btn btn-sm btn-neon-outline rounded-pill px-3">Gestionar</a>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-center gap-3">
                <?php foreach ($resumen['por_categoria'] as $cat): ?>
                    <?php
                        $u = (int) $cat['unidades'];
                        $pct = (int) max(6, round(($u / $maxUnidadesCat) * 100));
                        $tieneCrit = (int) $cat['criticos'] > 0;
                    ?>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                            <span class="fw-semibold">
                                <?= e($cat['nombre']) ?>
                                <?php if ($tieneCrit): ?>
                                    <span class="badge rounded-pill text-bg-danger ms-1" style="font-size:0.65rem;">
                                        <?= (int) $cat['criticos'] ?> bajo
                                    </span>
                                <?php endif; ?>
                            </span>
                            <span class="font-mono text-info fw-semibold"><?= $u ?> u.</span>
                        </div>
                        <div class="progress ts-progress">
                            <div class="progress-bar <?= $tieneCrit ? 'ts-progress-bar-danger' : 'ts-progress-bar-cyan' ?>"
                                 style="width: <?= $pct ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Ultimos movimientos (Kardex en vivo) -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
        <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-clock-history text-info fs-5"></i>
            Actividad Reciente del Inventario (Kardex)
        </h2>
        <a href="movimientos.php" class="btn btn-sm btn-neon-outline rounded-pill px-3">Ver historial completo</a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($resumen['ultimos_movimientos'])): ?>
            <div class="p-4 text-center text-body-secondary">Sin movimientos registrados todavia.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Fecha</th>
                            <th>Producto</th>
                            <th>Movimiento</th>
                            <th class="text-center">Cambio Stock</th>
                            <th class="pe-4">Responsable y Observacion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resumen['ultimos_movimientos'] as $mov): ?>
                            <?php $esEntrada = $mov['tipo'] === 'entrada'; ?>
                            <tr>
                                <td class="ps-4 small font-mono text-nowrap text-body-secondary">
                                    <?= e(date('d/m H:i', strtotime($mov['fecha_hora']))) ?>
                                </td>
                                <td>
                                    <span class="badge ts-code-pill me-1"><?= e($mov['producto_codigo']) ?></span>
                                    <span class="fw-semibold"><?= e($mov['producto_nombre']) ?></span>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge rounded-pill <?= $esEntrada ? 'text-bg-success' : 'text-bg-warning' ?> px-3">
                                        <i class="bi <?= $esEntrada ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?> me-1"></i>
                                        <?= $esEntrada ? '+' . (int) $mov['cantidad'] . ' Entrada' : '-' . (int) $mov['cantidad'] . ' Salida' ?>
                                    </span>
                                </td>
                                <td class="text-center font-mono small text-nowrap">
                                    <span class="text-body-secondary"><?= (int) $mov['stock_anterior'] ?></span>
                                    <i class="bi bi-arrow-right mx-1 text-info"></i>
                                    <strong><?= (int) $mov['stock_resultante'] ?> u.</strong>
                                </td>
                                <td class="pe-4 small">
                                    <span class="fw-semibold"><?= e($mov['usuario_nombre']) ?></span>
                                    <span class="text-body-secondary"> · <?= e($mov['observacion']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
