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

$tituloPagina = 'Acceso al sistema';
$paginaActual = 'login';
require __DIR__ . '/views/partials/header.php';
?>

<div class="ts-login-wrapper py-3">
    <div class="card ts-login-card border-0">
        <div class="row g-0">
            <!-- Panel visual Cyber-Neon -->
            <div class="col-lg-6 ts-login-visual p-4 p-md-5 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <span class="ts-brand-icon" style="width:44px;height:44px;font-size:1.4rem;">
                            <i class="bi bi-cpu-fill"></i>
                        </span>
                        <div>
                            <div class="ts-brand-text fw-bold fs-4 lh-1">TecnoStock</div>
                            <div class="font-mono text-info" style="font-size:0.72rem;">INVENTORY CORE · v2.0</div>
                        </div>
                    </div>

                    <h1 class="h2 fw-bold mb-3" style="letter-spacing:-0.02em;">
                        Adios a las planillas rotas. Control total en vivo.
                    </h1>
                    <p class="text-light text-opacity-75 mb-4">
                        Plataforma web de inventario disenada para el encargado de bodega de TecnoStock: rapida, segura y con alertas automaticas de reposicion.
                    </p>
                </div>

                <div class="d-flex flex-column gap-2">
                    <div class="ts-feature-chip d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-info fs-5"></i>
                        <span>Consultas preparadas PDO + transacciones atomicas MySQL</span>
                    </div>
                    <div class="ts-feature-chip d-flex align-items-center gap-2">
                        <i class="bi bi-bell-fill text-danger fs-5"></i>
                        <span>Alertas en tiempo real cuando el stock cae bajo el minimo</span>
                    </div>
                    <div class="ts-feature-chip d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history text-warning fs-5"></i>
                        <span>Kardex auditable por usuario y borrado logico seguro</span>
                    </div>
                </div>
            </div>

            <!-- Panel de formulario -->
            <div class="col-lg-6 p-4 p-md-5 d-flex flex-column justify-content-center">
                <div class="mb-4">
                    <span class="ts-status-pill mb-2">
                        <span class="ts-live-dot"></span>
                        Acceso protegido
                    </span>
                    <h2 class="h4 fw-bold mt-2 mb-1">Iniciar sesion</h2>
                    <p class="text-body-secondary small mb-0">
                        Ingresa con tu cuenta de encargado de inventario.
                    </p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 small rounded-3" role="alert">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                        <div><?= e($error) ?></div>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" id="formLogin" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="correo" class="form-label fw-semibold small">Correo electronico</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope text-info"></i></span>
                            <input type="email" class="form-control" id="correo" name="correo"
                                   value="<?= e($correoIngresado) ?>"
                                   placeholder="encargado@tecnostock.cl" required autofocus>
                            <div class="invalid-feedback">Ingresa un correo electronico valido.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="clave" class="form-label fw-semibold small">Contrasena</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock text-info"></i></span>
                            <input type="password" class="form-control" id="clave" name="clave"
                                   placeholder="••••••••" required>
                            <div class="invalid-feedback">Ingresa tu contrasena.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-neon w-100 py-2 rounded-pill">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Ingresar al centro de control
                    </button>
                </form>

                <hr class="my-4 border-secondary border-opacity-25">

                <div class="rounded-3 p-3 small border border-info border-opacity-25 bg-info bg-opacity-10 d-flex justify-content-between align-items-center gap-2">
                    <div class="font-mono" style="font-size:0.78rem;">
                        <div class="text-info fw-bold">Demo Encargado:</div>
                        <div>encargado@tecnostock.cl</div>
                        <div>Tecno2026*</div>
                    </div>
                    <button type="button" id="btnAutoFillDemo" class="btn btn-sm btn-neon-outline rounded-pill text-nowrap">
                        <i class="bi bi-magic me-1"></i>Rellenar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/views/partials/footer.php'; ?>
