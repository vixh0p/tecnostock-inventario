<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';

iniciar_sesion_segura();
if (usuario_actual()) {
    redirect('index.php');
}

$error = '';
$correoIngresado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesion de formulario invalida. Recarga la pagina e intenta nuevamente.';
    } else {
        $correoIngresado = trim((string) ($_POST['correo'] ?? ''));
        $claveIngresada  = (string) ($_POST['clave'] ?? '');

        $pdo = get_pdo();
        $res = autenticar_usuario($pdo, $correoIngresado, $claveIngresada);

        if ($res['ok']) {
            guardar_sesion_usuario($res['usuario']);
            set_flash('success', 'Bienvenido/a a TecnoStock, ' . $res['usuario']['nombre'] . '.');
            redirect('index.php');
        } else {
            $error = $res['error'];
        }
    }
}

$tituloPagina = 'Iniciar sesion';
$paginaActual = 'login';
require __DIR__ . '/views/partials/header.php';
?>

<div class="ts-login-wrapper">
    <div class="card shadow border-0 ts-login-card">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="ts-brand-icon mx-auto mb-3" style="width:54px;height:54px;font-size:1.7rem;background:#0f172a;color:#38bdf8;">
                    <i class="bi bi-cpu-fill"></i>
                </div>
                <h1 class="h4 fw-bold mb-1">TecnoStock</h1>
                <p class="text-body-secondary small mb-0">Sistema Web de Control de Inventario</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 small" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php" id="formLogin" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="correo" class="form-label fw-semibold">Correo electronico</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" id="correo" name="correo"
                               value="<?= e($correoIngresado) ?>"
                               placeholder="encargado@tecnostock.cl" required autofocus>
                        <div class="invalid-feedback">Ingresa un correo electronico valido.</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="clave" class="form-label fw-semibold">Contrasena</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="clave" name="clave"
                               placeholder="••••••••" required>
                        <div class="invalid-feedback">Ingresa tu contrasena.</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Ingresar al inventario
                </button>
            </form>

            <hr class="my-4">
            <div class="bg-body-tertiary rounded-3 p-3 small">
                <div class="fw-semibold text-body-secondary mb-1">
                    <i class="bi bi-key me-1"></i>Acceso de demostracion (Encargado):
                </div>
                <div class="font-monospace">
                    Correo: <strong>encargado@tecnostock.cl</strong><br>
                    Clave: <strong>Tecno2026*</strong>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
