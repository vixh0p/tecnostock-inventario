<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();
$pdo     = get_pdo();

$idEditar = filter_var($_GET['id'] ?? $_POST['id_producto'] ?? '', FILTER_VALIDATE_INT);
$esEdicion = $idEditar !== false && $idEditar > 0;
$productoExistente = null;

if ($esEdicion) {
    $productoExistente = obtener_producto_por_id($pdo, (int) $idEditar);
    if (!$productoExistente) {
        set_flash('danger', 'El producto que intentas editar no existe.');
        redirect('productos.php');
    }
}

$categorias = obtener_categorias($pdo, !$esEdicion);
$errores    = [];

$form = [
    'codigo'       => $productoExistente['codigo']       ?? '',
    'nombre'       => $productoExistente['nombre']       ?? '',
    'id_categoria' => $productoExistente['id_categoria'] ?? '',
    'descripcion'  => $productoExistente['descripcion']  ?? '',
    'precio'       => isset($productoExistente['precio']) ? (string) (float) $productoExistente['precio'] : '',
    'stock_actual' => isset($productoExistente['stock_actual']) ? (string) $productoExistente['stock_actual'] : '0',
    'stock_minimo' => isset($productoExistente['stock_minimo']) ? (string) $productoExistente['stock_minimo'] : '5',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad invalido. Vuelve a enviar el formulario.';
    } else {
        $form = [
            'codigo'       => trim((string) ($_POST['codigo'] ?? '')),
            'nombre'       => trim((string) ($_POST['nombre'] ?? '')),
            'id_categoria' => (string) ($_POST['id_categoria'] ?? ''),
            'descripcion'  => trim((string) ($_POST['descripcion'] ?? '')),
            'precio'       => trim((string) ($_POST['precio'] ?? '')),
            'stock_actual' => trim((string) ($_POST['stock_actual'] ?? '')),
            'stock_minimo' => trim((string) ($_POST['stock_minimo'] ?? '')),
        ];

        if ($esEdicion) {
            $res = actualizar_producto($pdo, (int) $idEditar, $form, (int) $usuario['id_usuario']);
            if ($res['ok']) {
                $aviso = $res['stock_bajo']
                    ? ' Producto actualizado. Atencion: su stock actual esta bajo el minimo.'
                    : ' Producto actualizado correctamente.';
                set_flash($res['stock_bajo'] ? 'warning' : 'success', trim($aviso));
                redirect('productos.php');
            }
            $errores = $res['errores'];
        } else {
            $res = crear_producto($pdo, $form, (int) $usuario['id_usuario']);
            if ($res['ok']) {
                $aviso = $res['stock_bajo']
                    ? "Producto {$res['codigo']} registrado con alerta de stock bajo."
                    : "Producto {$res['codigo']} registrado correctamente en el catalogo.";
                set_flash($res['stock_bajo'] ? 'warning' : 'success', $aviso);
                redirect('productos.php');
            }
            $errores = $res['errores'];
        }
    }
}

$tituloPagina = $esEdicion ? 'Editar producto' : 'Nuevo producto';
$paginaActual = 'productos';
require __DIR__ . '/views/partials/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h3 fw-bold mb-1">
                    <?= $esEdicion ? 'Editar Producto' : 'Registrar Nuevo Producto' ?>
                </h1>
                <p class="text-body-secondary small mb-0">
                    <?= $esEdicion
                        ? 'Actualiza precio, descripcion, categoria o parametros de stock.'
                        : 'El codigo debe ser unico y todos los valores numericos deben ser mayores o iguales a cero.' ?>
                </p>
            </div>
            <a href="productos.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Volver
            </a>
        </div>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-danger shadow-sm" role="alert">
                <div class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-1"></i>Revisa los siguientes datos (validacion en servidor):</div>
                <ul class="mb-0 ps-3">
                    <?php foreach ($errores as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form method="post" action="producto_form.php<?= $esEdicion ? '?id=' . (int) $idEditar : '' ?>"
                      id="formProducto" novalidate>
                    <?= csrf_field() ?>
                    <?php if ($esEdicion): ?>
                        <input type="hidden" name="id_producto" value="<?= (int) $idEditar ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="codigo" class="form-label fw-semibold">Codigo unico *</label>
                            <input type="text" class="form-control text-uppercase font-monospace" id="codigo" name="codigo"
                                   value="<?= e($form['codigo']) ?>"
                                   placeholder="Ej. TEC-001" maxlength="30" required>
                            <div class="invalid-feedback">Ingresa un codigo valido (2 a 30 caracteres).</div>
                        </div>

                        <div class="col-md-8">
                            <label for="nombre" class="form-label fw-semibold">Nombre del producto *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre"
                                   value="<?= e($form['nombre']) ?>"
                                   placeholder="Ej. Teclado Mecanico HyperClick" maxlength="120" required>
                            <div class="invalid-feedback">Ingresa el nombre del producto.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="id_categoria" class="form-label fw-semibold">Categoria *</label>
                            <select class="form-select" id="id_categoria" name="id_categoria" required>
                                <option value="">Selecciona una categoria...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int) $cat['id_categoria'] ?>"
                                        <?= (string) $cat['id_categoria'] === (string) $form['id_categoria'] ? 'selected' : '' ?>>
                                        <?= e($cat['nombre']) ?><?= $cat['estado'] !== 'activo' ? ' (Inactiva)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Debes seleccionar una categoria.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="precio" class="form-label fw-semibold">Precio unitario (CLP) *</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" class="form-control" id="precio" name="precio"
                                       value="<?= e($form['precio']) ?>"
                                       min="0" step="0.01" placeholder="29990" required>
                                <div class="invalid-feedback">El precio no puede ser negativo.</div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_actual" class="form-label fw-semibold">Stock actual *</label>
                            <input type="number" class="form-control" id="stock_actual" name="stock_actual"
                                   value="<?= e($form['stock_actual']) ?>"
                                   min="0" step="1" required>
                            <div class="form-text">
                                <?= $esEdicion
                                    ? 'Si ajustas este numero aqui, se registrara un movimiento de ajuste auditable.'
                                    : 'Si es mayor a 0, se crea automaticamente un movimiento de entrada inicial.' ?>
                            </div>
                            <div class="invalid-feedback">Debe ser un entero mayor o igual a 0.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_minimo" class="form-label fw-semibold">Stock minimo de alerta *</label>
                            <input type="number" class="form-control" id="stock_minimo" name="stock_minimo"
                                   value="<?= e($form['stock_minimo']) ?>"
                                   min="0" step="1" required>
                            <div class="form-text">Se mostrara alerta roja cuando el stock actual sea menor que este valor.</div>
                            <div class="invalid-feedback">Debe ser un entero mayor o igual a 0.</div>
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label fw-semibold">Descripcion</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"
                                      placeholder="Caracteristicas principales, compatibilidad o modelo..."><?= e($form['descripcion']) ?></textarea>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="d-flex justify-content-end gap-2">
                        <a href="productos.php" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-lg me-1"></i>
                            <?= $esEdicion ? 'Guardar cambios' : 'Registrar producto' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
