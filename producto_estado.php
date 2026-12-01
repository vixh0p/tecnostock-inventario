<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

$usuario = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('productos.php');
}

if (!validar_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Solicitud invalida (error CSRF). Intenta nuevamente.');
    redirect('productos.php');
}

$idProducto  = filter_var($_POST['id_producto'] ?? '', FILTER_VALIDATE_INT);
$nuevoEstado = (string) ($_POST['nuevo_estado'] ?? '');

if ($idProducto === false || $idProducto <= 0) {
    set_flash('danger', 'Identificador de producto invalido.');
    redirect('productos.php');
}

$pdo = get_pdo();
$res = cambiar_estado_producto($pdo, (int) $idProducto, $nuevoEstado);

if (!$res['ok']) {
    set_flash('danger', $res['error']);
    redirect('productos.php');
}

if ($nuevoEstado === 'inactivo') {
    $detalle = $res['total_movimientos'] > 0
        ? " Se conservaron sus {$res['total_movimientos']} movimiento(s) historico(s) mediante borrado logico."
        : ' Ya no aparecera en el catalogo activo.';
    set_flash('info', "Producto {$res['codigo']} ({$res['producto']}) desactivado." . $detalle);
} else {
    set_flash('success', "Producto {$res['codigo']} ({$res['producto']}) reactivado correctamente.");
}

redirect('productos.php');
