<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();
$pdo     = get_pdo();
$resumen = obtener_resumen_dashboard($pdo);

$tituloPagina = 'Panel de control';
$paginaActual = 'dashboard';
require __DIR__ . '/views/partials/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Panel de Inventario</h1>
        <p class="text-body-secondary mb-0">
            Resumen en tiempo real de existencias, alertas de reposicion y actividad reciente.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="producto_form.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Nuevo producto
        </a>
        <a href="movimientos.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left-right me-1"></i>Registrar movimiento
        </a>
    </div>
</div>

<!-- Tarjetas KPI -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase">Productos activos</div>
                    <div class="fs-2 fw-bold"><?= $resumen['productos_activos'] ?></div>
                    <div class="small text-body-secondary">
                        <?= $resumen['unidades_totales'] ?> unidades totales
                    </div>
                </div>
                <div class="ts-kpi-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-box-seam-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card h-100 <?= $resumen['stock_bajo'] > 0 ? 'border-danger' : '' ?>">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase">Alertas stock bajo</div>
                    <div class="fs-2 fw-bold <?= $resumen['stock_bajo'] > 0 ? 'text-danger' : 'text-success' ?>">
                        <?= $resumen['stock_bajo'] ?>
                    </div>
                    <a href="productos.php?solo_critico=1" class="small text-decoration-none">
                        Ver productos criticos <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="ts-kpi-icon <?= $resumen['stock_bajo'] > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-success bg-opacity-10 text-success' ?>">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase">Valorizacion stock</div>
                    <div class="fs-3 fw-bold"><?= e(formato_clp($resumen['valor_inventario'])) ?></div>
                    <div class="small text-body-secondary">
                        Catalogo activo disponible
                    </div>
                </div>
                <div class="ts-kpi-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card ts-kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-body-secondary small fw-semibold text-uppercase">Movimientos hoy</div>
                    <div class="fs-2 fw-bold"><?= $resumen['movimientos_hoy'] ?></div>
                    <div class="small text-body-secondary">
                        <?= $resumen['productos_inactivos'] ?> inactivos preservados
                    </div>
                </div>
                <div class="ts-kpi-icon bg-info bg-opacity-10 text-info">
                    <i class="bi bi-activity"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Panel de alertas de stock bajo -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-body d-flex justify-content-between align-items-center py-3">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-triangle-fill text-danger"></i>
                    Productos que requieren reposicion
                </h2>
                <span class="badge rounded-pill text-bg-danger"><?= count($resumen['productos_criticos']) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($resumen['productos_criticos'])): ?>
                    <div class="p-4 text-center text-body-secondary">
                        <i class="bi bi-check-circle-fill text-success fs-2 d-block mb-2"></i>
                        Todo el catalogo activo esta sobre su stock minimo.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Actual / Min.</th>
                                    <th class="text-end">Accion</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($resumen['productos_criticos'] as $item): ?>
                                    <tr class="ts-row-low-stock">
                                        <td>
                                            <span class="badge text-bg-dark ts-code-pill me-1"><?= e($item['codigo']) ?></span>
                                            <span class="fw-semibold"><?= e($item['nombre']) ?></span>
                                            <div class="small text-body-secondary"><?= e($item['categoria']) ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge text-bg-danger fs-6"><?= (int) $item['stock_actual'] ?></span>
                                            <span class="text-body-secondary small">/ <?= (int) $item['stock_minimo'] ?></span>
                                        </td>
                                        <td class="text-end">
                                            <a href="movimientos.php?producto=<?= (int) $item['id_producto'] ?>&tipo=entrada"
                                               class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-plus-circle me-1"></i>Reponer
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

    <!-- Ultimos movimientos -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-body d-flex justify-content-between align-items-center py-3">
                <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary"></i>
                    Ultimos movimientos registrados
                </h2>
                <a href="movimientos.php" class="btn btn-sm btn-outline-secondary">Ver todos</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($resumen['ultimos_movimientos'])): ?>
                    <div class="p-4 text-center text-body-secondary">Sin movimientos registrados todavia.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($resumen['ultimos_movimientos'] as $mov): ?>
                            <?php $esEntrada = $mov['tipo'] === 'entrada'; ?>
                            <div class="list-group-item d-flex justify-content-between align-items-start gap-2 py-3">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge <?= $esEntrada ? 'text-bg-success' : 'text-bg-warning' ?>">
                                            <?= $esEntrada ? 'Entrada +' . (int) $mov['cantidad'] : 'Salida -' . (int) $mov['cantidad'] ?>
                                        </span>
                                        <strong class="small"><?= e($mov['producto_codigo']) ?> · <?= e($mov['producto_nombre']) ?></strong>
                                    </div>
                                    <div class="small text-body-secondary">
                                        <?= e($mov['observacion']) ?> · <i class="bi bi-person"></i> <?= e($mov['usuario_nombre']) ?>
                                    </div>
                                </div>
                                <div class="text-end text-nowrap">
                                    <div class="small fw-semibold">
                                        <?= (int) $mov['stock_anterior'] ?> &rarr; <?= (int) $mov['stock_resultante'] ?> u.
                                    </div>
                                    <div class="text-body-secondary" style="font-size:0.75rem;">
                                        <?= e(date('d/m H:i', strtotime($mov['fecha_hora']))) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
