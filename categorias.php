<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();
$pdo     = get_pdo();

$errores = [];
$editId  = filter_var($_GET['editar'] ?? '', FILTER_VALIDATE_INT);
$editCat = null;

if ($editId !== false && $editId > 0) {
    $st = $pdo->prepare('SELECT * FROM categorias WHERE id_categoria = :id LIMIT 1');
    $st->execute([':id' => $editId]);
    $editCat = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad invalido.';
    } else {
        $accion = (string) ($_POST['accion'] ?? 'guardar');

        if ($accion === 'estado') {
            $idCat       = filter_var($_POST['id_categoria'] ?? '', FILTER_VALIDATE_INT);
            $nuevoEstado = (string) ($_POST['nuevo_estado'] ?? '');

            if ($idCat && in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
                $upd = $pdo->prepare('UPDATE categorias SET estado = :estado WHERE id_categoria = :id');
                $upd->execute([':estado' => $nuevoEstado, ':id' => $idCat]);
                set_flash('info', 'Estado de la categoria actualizado.');
                redirect('categorias.php');
            }
        } else {
            $idCat       = filter_var($_POST['id_categoria'] ?? '', FILTER_VALIDATE_INT);
            $nombre      = trim((string) ($_POST['nombre'] ?? ''));
            $descripcion = trim((string) ($_POST['descripcion'] ?? ''));

            if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80) {
                $errores[] = 'El nombre de la categoria debe tener entre 2 y 80 caracteres.';
            }
            if (mb_strlen($descripcion) > 255) {
                $errores[] = 'La descripcion no puede superar los 255 caracteres.';
            }

            if (empty($errores)) {
                try {
                    if ($idCat && $idCat > 0) {
                        $stmt = $pdo->prepare(
                            'UPDATE categorias SET nombre = :nombre, descripcion = :descripcion WHERE id_categoria = :id'
                        );
                        $stmt->execute([
                            ':nombre'      => $nombre,
                            ':descripcion' => $descripcion,
                            ':id'          => $idCat,
                        ]);
                        set_flash('success', "Categoria '{$nombre}' actualizada correctamente.");
                    } else {
                        $stmt = $pdo->prepare(
                            "INSERT INTO categorias (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 'activo')"
                        );
                        $stmt->execute([
                            ':nombre'      => $nombre,
                            ':descripcion' => $descripcion,
                        ]);
                        set_flash('success', "Categoria '{$nombre}' creada correctamente.");
                    }
                    redirect('categorias.php');
                } catch (PDOException $e) {
                    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                        $errores[] = "Ya existe una categoria con el nombre '{$nombre}'.";
                    } else {
                        $errores[] = 'No se pudo guardar la categoria.';
                    }
                }
            }
        }
    }
}

$categorias = obtener_categorias($pdo, false);

$tituloPagina = 'Categorias';
$paginaActual = 'categorias';
require __DIR__ . '/views/partials/header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Gestion de Categorias</h1>
    <p class="text-body-secondary mb-0">
        Organiza los accesorios tecnologicos del catalogo para facilitar busquedas y reportes.
    </p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-body py-3">
                <h2 class="h6 fw-bold mb-0">
                    <?= $editCat ? 'Editar Categoria' : 'Nueva Categoria' ?>
                </h2>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errores as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="categorias.php" id="formCategoria" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="accion" value="guardar">
                    <?php if ($editCat): ?>
                        <input type="hidden" name="id_categoria" value="<?= (int) $editCat['id_categoria'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="cat_nombre" class="form-label fw-semibold">Nombre *</label>
                        <input type="text" class="form-control" id="cat_nombre" name="nombre"
                               value="<?= e($editCat['nombre'] ?? '') ?>"
                               placeholder="Ej. Gaming y Streaming" maxlength="80" required>
                        <div class="invalid-feedback">Ingresa un nombre valido.</div>
                    </div>

                    <div class="mb-3">
                        <label for="cat_descripcion" class="form-label fw-semibold">Descripcion</label>
                        <textarea class="form-control" id="cat_descripcion" name="descripcion" rows="3"
                                  maxlength="255" placeholder="Breve descripcion de los productos agrupados..."><?= e($editCat['descripcion'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-check-lg me-1"></i><?= $editCat ? 'Actualizar' : 'Crear categoria' ?>
                        </button>
                        <?php if ($editCat): ?>
                            <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-body py-3">
                <h2 class="h6 fw-bold mb-0">Categorias registradas (<?= count($categorias) ?>)</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Categoria</th>
                                <th class="text-center">Productos</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorias as $c): ?>
                                <tr class="<?= $c['estado'] !== 'activo' ? 'ts-row-inactive' : '' ?>">
                                    <td>
                                        <div class="fw-semibold"><?= e($c['nombre']) ?></div>
                                        <div class="small text-body-secondary"><?= e($c['descripcion']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill ts-cat-badge font-mono"><?= (int) $c['total_productos'] ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $c['estado'] === 'activo' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= ucfirst($c['estado']) ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="categorias.php?editar=<?= (int) $c['id_categoria'] ?>"
                                           class="btn btn-sm btn-outline-primary" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="post" action="categorias.php" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="accion" value="estado">
                                            <input type="hidden" name="id_categoria" value="<?= (int) $c['id_categoria'] ?>">
                                            <input type="hidden" name="nuevo_estado" value="<?= $c['estado'] === 'activo' ? 'inactivo' : 'activo' ?>">
                                            <button type="submit"
                                                    class="btn btn-sm <?= $c['estado'] === 'activo' ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                    title="<?= $c['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?>">
                                                <i class="bi <?= $c['estado'] === 'activo' ? 'bi-slash-circle' : 'bi-arrow-clockwise' ?>"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
