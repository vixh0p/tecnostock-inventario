<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';

iniciar_sesion_segura();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validar_csrf($_POST['csrf_token'] ?? null)) {
    cerrar_sesion();
    iniciar_sesion_segura();
    set_flash('info', 'Sesion cerrada correctamente.');
}

redirect('login.php');
