<?php
declare(strict_types=1);

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/inventory_service.php';

iniciar_sesion_segura();
header('Content-Type: application/json; charset=utf-8');

if (!usuario_actual()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesion expirada. Inicia sesion nuevamente.']);
    exit;
}

$idProducto = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($idProducto === false || $idProducto <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'ID de producto invalido.']);
    exit;
}

$pdo    = get_pdo();
$kardex = obtener_kardex_producto($pdo, (int) $idProducto);

if (!$kardex) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Producto no encontrado.']);
    exit;
}

echo json_encode([
    'ok'          => true,
    'producto'    => [
        'id_producto'  => (int) $kardex['producto']['id_producto'],
        'codigo'       => $kardex['producto']['codigo'],
        'nombre'       => $kardex['producto']['nombre'],
        'stock_actual' => (int) $kardex['producto']['stock_actual'],
        'stock_minimo' => (int) $kardex['producto']['stock_minimo'],
        'estado'       => $kardex['producto']['estado'],
    ],
    'movimientos' => $kardex['movimientos'],
], JSON_UNESCAPED_UNICODE);
