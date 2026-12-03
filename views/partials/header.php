<?php
declare(strict_types=1);

/**
 * Encabezado compartido con diseno Cyber-Neon, navegacion responsiva,
 * contador dinamico de alertas de stock bajo y soporte de tema oscuro/claro.
 */

$paginaActual = $paginaActual ?? '';
$tituloPagina = $tituloPagina ?? 'TecnoStock';
$usuarioNav   = usuario_actual();
$pdoNav       = get_pdo();
$alertasNav   = $usuarioNav ? contar_productos_stock_bajo($pdoNav) : 0;
$flash        = get_flash();
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina) ?> · TecnoStock</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="public/css/app.css" rel="stylesheet">
    <script>
        (function () {
            const savedTheme = localStorage.getItem('tecnostock_theme');
            if (savedTheme === 'dark' || savedTheme === 'light') {
                document.documentElement.setAttribute('data-bs-theme', savedTheme);
            } else {
                document.documentElement.setAttribute('data-bs-theme', 'dark');
            }
        })();
    </script>
</head>
<body class="ts-body d-flex flex-column min-vh-100">

<?php if ($usuarioNav): ?>
<nav class="navbar navbar-expand-lg navbar-dark ts-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <span class="ts-brand-icon"><i class="bi bi-cpu-fill"></i></span>
            <span class="ts-brand-text fs-5">TecnoStock</span>
            <span class="badge rounded-pill font-mono d-none d-sm-inline-block"
                  style="font-size:0.65rem;background:rgba(0,240,255,0.14);color:#67e8f9;border:1px solid rgba(0,240,255,0.4);">
                v2.0
            </span>
        </a>

        <button class="navbar-toggler border-info border-opacity-50" type="button" data-bs-toggle="collapse" data-bs-target="#tsMainNav"
                aria-controls="tsMainNav" aria-expanded="false" aria-label="Abrir navegacion">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="tsMainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $paginaActual === 'dashboard' ? 'active fw-semibold' : '' ?>" href="index.php">
                        <i class="bi bi-grid-1x2-fill me-1"></i>Panel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center gap-1 <?= $paginaActual === 'productos' ? 'active fw-semibold' : '' ?>" href="productos.php">
                        <i class="bi bi-box-seam-fill me-1"></i>Productos
                        <?php if ($alertasNav > 0): ?>
                            <span class="badge rounded-pill text-bg-danger ts-pulse-badge ms-1" title="Productos con stock bajo">
                                <?= $alertasNav ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $paginaActual === 'movimientos' ? 'active fw-semibold' : '' ?>" href="movimientos.php">
                        <i class="bi bi-arrow-left-right me-1"></i>Movimientos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $paginaActual === 'categorias' ? 'active fw-semibold' : '' ?>" href="categorias.php">
                        <i class="bi bi-tags-fill me-1"></i>Categorias
                    </a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnToggleTheme" class="btn btn-sm btn-neon-outline" title="Cambiar modo Neon Oscuro / Claro">
                    <i class="bi bi-sun-fill" id="themeIcon"></i>
                </button>
                <span class="badge bg-white bg-opacity-10 text-light border border-info border-opacity-25 px-3 py-2 d-none d-xl-inline-flex align-items-center gap-2 rounded-pill">
                    <span class="ts-live-dot"></span>
                    <?= e($usuarioNav['nombre']) ?>
                </span>
                <form method="post" action="logout.php" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-power me-1"></i>Salir
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container py-4 flex-grow-1">
<?php if ($flash): ?>
    <?php
        $alertMap = [
            'success' => ['class' => 'alert-success', 'icon' => 'bi-check-circle-fill'],
            'danger'  => ['class' => 'alert-danger',  'icon' => 'bi-exclamation-octagon-fill'],
            'warning' => ['class' => 'alert-warning', 'icon' => 'bi-exclamation-triangle-fill'],
            'info'    => ['class' => 'alert-info',    'icon' => 'bi-info-circle-fill'],
        ];
        $cfg = $alertMap[$flash['tipo']] ?? $alertMap['info'];
    ?>
    <div class="alert <?= $cfg['class'] ?> alert-dismissible fade show shadow-sm d-flex align-items-center gap-2 rounded-4" role="alert">
        <i class="bi <?= $cfg['icon'] ?> fs-5"></i>
        <div class="flex-grow-1"><?= e($flash['mensaje']) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>

    <?php if (!empty($flash['extra']['toast_titulo'])): ?>
        <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1080;">
            <div id="tsMovementToast" class="toast align-items-center border-0 shadow-lg <?= !empty($flash['extra']['alerta_bajo']) ? 'text-bg-danger' : 'text-bg-success' ?>"
                 role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="6500">
                <div class="d-flex">
                    <div class="toast-body">
                        <div class="fw-bold mb-1">
                            <i class="bi <?= !empty($flash['extra']['alerta_bajo']) ? 'bi-exclamation-triangle-fill' : 'bi-check2-circle' ?> me-1"></i>
                            <?= e($flash['extra']['toast_titulo']) ?>
                        </div>
                        <div class="small"><?= e($flash['extra']['toast_detalle'] ?? '') ?></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>
