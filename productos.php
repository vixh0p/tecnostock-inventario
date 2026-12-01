<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();
$pdo     = get_pdo();

$filtros = [
    'q'            => trim((string) ($_GET['q'] ?? '')),
    'categoria'    => (string) ($_GET['categoria'] ?? ''),
    'estado'       => (string) ($_GET['estado'] ?? 'activos'),
    'solo_critico' => !empty($_GET['solo_critico']),
];

if (!in_array($filtros['estado'], ['activos', 'inactivos', 'todos'], true)) {
    $filtros['estado'] = 'activos';
}

$categorias  = obtener_categorias($pdo, false);
$productos   = buscar_productos($pdo, $filtros);
$totalBajo   = contar_productos_stock_bajo($pdo);

$tituloPagina = 'Catalogo de productos';
$paginaActual = 'productos';
require __DIR__ . '/views/partials/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Catalogo de Productos</h1>
        <p class="text-body-secondary mb-0">
            Administra existencias, busca por nombre, codigo o categoria y controla alertas de stock minimo.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php
            $urlCritico = $filtros['solo_critico']
                ? 'productos.php'
                : 'productos.php?solo_critico=1';
        ?>
        <a href="<?= e($urlCritico) ?>"
           class="btn <?= $filtros['solo_critico'] ? 'btn-danger' : 'btn-outline-danger' ?>">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Solo Stock Critico
            <span class="badge <?= $filtros['solo_critico'] ? 'text-bg-light text-danger' : 'text-bg-danger' ?> ms-1">
                <?= $totalBajo ?>
            </span>
        </a>
        <a href="producto_form.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Nuevo producto
        </a>
    </div>
</div>

<!-- Barra de busqueda y filtros -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="get" action="productos.php" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold mb-1">Buscar producto</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="q" name="q"
                           value="<?= e($filtros['q']) ?>"
                           placeholder="Nombre, codigo (ej. TEC-001) o categoria...">
                </div>
            </div>

            <div class="col-md-3">
                <label for="categoria" class="form-label small fw-semibold mb-1">Categoria</label>
                <select class="form-select" id="categoria" name="categoria">
                    <option value="">Todas las categorias</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int) $cat['id_categoria'] ?>"
                            <?= (string) $cat['id_categoria'] === $filtros['categoria'] ? 'selected' : '' ?>>
                            <?= e($cat['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="estado" class="form-label small fw-semibold mb-1">Estado</label>
                <select class="form-select" id="estado" name="estado">
                    <option value="activos"   <?= $filtros['estado'] === 'activos'   ? 'selected' : '' ?>>Solo activos</option>
                    <option value="inactivos" <?= $filtros['estado'] === 'inactivos' ? 'selected' : '' ?>>Desactivados</option>
                    <option value="todos"     <?= $filtros['estado'] === 'todos'     ? 'selected' : '' ?>>Todos</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">Filtrar</button>
                <a href="productos.php" class="btn btn-outline-secondary" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabla de productos -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold">
            Mostrando <span class="badge text-bg-primary"><?= count($productos) ?></span> producto(s)
        </span>
        <?php if ($filtros['solo_critico']): ?>
            <span class="badge text-bg-danger">Filtro activo: stock actual &lt; stock minimo</span>
        <?php endif; ?>
    </div>

    <div class="card-body p-0">
        <?php if (empty($productos)): ?>
            <div class="p-5 text-center text-body-secondary">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                No se encontraron productos con los filtros seleccionados.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Codigo</th>
                            <th>Producto</th>
                            <th>Categoria</th>
                            <th class="text-end">Precio</th>
                            <th class="text-center">Stock / Min.</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $p): ?>
                            <?php
                                $info = estado_stock_info((int) $p['stock_actual'], (int) $p['stock_minimo'], $p['estado']);
                                $esBajo = $p['estado'] === 'activo' && (int) $p['stock_actual'] < (int) $p['stock_minimo'];
                                $rowClass = $p['estado'] !== 'activo'
                                    ? 'ts-row-inactive'
                                    : ($esBajo ? 'ts-row-low-stock' : '');
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td>
                                    <span class="badge text-bg-dark ts-code-pill"><?= e($p['codigo']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= e($p['nombre']) ?></div>
                                    <?php if (!empty($p['descripcion'])): ?>
                                        <div class="small text-body-secondary text-truncate" style="max-width: 260px;">
                                            <?= e($p['descripcion']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge text-bg-light border text-dark"><?= e($p['categoria_nombre']) ?></span></td>
                                <td class="text-end fw-semibold text-nowrap"><?= e(formato_clp($p['precio'])) ?></td>
                                <td class="text-center text-nowrap">
                                    <span class="fw-bold <?= $esBajo ? 'text-danger fs-5' : '' ?>">
                                        <?= (int) $p['stock_actual'] ?>
                                    </span>
                                    <span class="text-body-secondary small">/ <?= (int) $p['stock_minimo'] ?></span>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge <?= $info['badge'] ?>">
                                        <i class="bi <?= $info['icono'] ?> me-1"></i><?= e($info['texto']) ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button"
                                                class="btn btn-outline-secondary btn-ver-kardex"
                                                data-id="<?= (int) $p['id_producto'] ?>"
                                                title="Ver historial de movimientos (Kardex)">
                                            <i class="bi bi-clock-history"></i>
                                        </button>

                                        <?php if ($p['estado'] === 'activo'): ?>
                                            <a href="movimientos.php?producto=<?= (int) $p['id_producto'] ?>"
                                               class="btn btn-outline-success" title="Registrar entrada o salida">
                                                <i class="bi bi-arrow-left-right"></i>
                                            </a>
                                        <?php endif; ?>

                                        <a href="producto_form.php?id=<?= (int) $p['id_producto'] ?>"
                                           class="btn btn-outline-primary" title="Editar producto">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                    </div>

                                    <?php if ($p['estado'] === 'activo'): ?>
                                        <?php
                                            $movs = (int) $p['total_movimientos'];
                                            $msgConfirm = $movs > 0
                                                ? "¿Desactivar {$p['codigo']} ({$p['nombre']})? Tiene {$movs} movimiento(s) registrado(s); se conservara su historial sin eliminarlo fisicamente."
                                                : "¿Desactivar {$p['codigo']} ({$p['nombre']}) del catalogo activo?";
                                        ?>
                                        <form method="post" action="producto_estado.php" class="d-inline ms-1"
                                              data-confirm-msg="<?= e($msgConfirm) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_producto" value="<?= (int) $p['id_producto'] ?>">
                                            <input type="hidden" name="nuevo_estado" value="inactivo">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar producto (borrado logico)">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="producto_estado.php" class="d-inline ms-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_producto" value="<?= (int) $p['id_producto'] ?>">
                                            <input type="hidden" name="nuevo_estado" value="activo">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Reactivar producto">
                                                <i class="bi bi-arrow-clockwise"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Kardex (historial rapido por producto) -->
<div class="modal fade" id="modalKardex" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="kardexTitulo">Historial de movimientos</h5>
                    <div class="small text-body-secondary" id="kardexSubtitulo"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="kardexBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
