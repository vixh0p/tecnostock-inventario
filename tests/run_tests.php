<?php
declare(strict_types=1);

/**
 * Suite automatizada de pruebas funcionales y de reglas de negocio para TecnoStock.
 * Ejecuta flujos normales, errores y casos limite contra MySQL real
 * y limpia los registros creados al finalizar.
 *
 * Uso: C:\xampp\php\php.exe tests\run_tests.php
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/inventory_service.php';

$pdo = get_pdo();
$passed = 0;
$failed = 0;
$testProductIds = [];

function assert_true(string $id, string $nombre, bool $condicion, string $detalle = ''): void
{
    global $passed, $failed;
    if ($condicion) {
        $passed++;
        echo "[PASS] {$id} - {$nombre}" . ($detalle !== '' ? " ({$detalle})" : '') . PHP_EOL;
    } else {
        $failed++;
        echo "[FAIL] {$id} - {$nombre}" . ($detalle !== '' ? " -> {$detalle}" : '') . PHP_EOL;
    }
}

echo "==================================================================" . PHP_EOL;
echo " TecnoStock - Suite de Pruebas Automatizadas (PHP 8 + PDO + MySQL)" . PHP_EOL;
echo "==================================================================" . PHP_EOL;

try {
    // CP-01: Login exitoso con usuario precargado
    $loginOk = autenticar_usuario($pdo, 'encargado@tecnostock.cl', 'Tecno2026*');
    assert_true('CP-01', 'Login exitoso con credenciales validas', $loginOk['ok'] === true && $loginOk['usuario']['id_usuario'] === 1);

    // CP-02: Login rechazado con clave incorrecta
    $loginBad = autenticar_usuario($pdo, 'encargado@tecnostock.cl', 'ClaveErronea123');
    assert_true('CP-02', 'Login rechazado con contrasena incorrecta', $loginBad['ok'] === false);

    // CP-03: Registro de producto valido con stock inicial
    $codigoTest = 'TST-999';
    $creado = crear_producto($pdo, [
        'codigo'       => $codigoTest,
        'nombre'       => 'Teclado Prueba Automatizada',
        'descripcion'  => 'Producto temporal de verificacion E2E',
        'id_categoria' => 1,
        'precio'       => 45990,
        'stock_actual' => 10,
        'stock_minimo' => 5,
    ], 1);
    assert_true('CP-03', 'Registro de producto valido (stock 10, minimo 5)', $creado['ok'] === true);
    $idTest = (int) ($creado['id_producto'] ?? 0);
    if ($idTest > 0) {
        $testProductIds[] = $idTest;
    }

    // CP-04: Regla RN-01 - Rechazar codigo duplicado
    $dup = crear_producto($pdo, [
        'codigo'       => $codigoTest,
        'nombre'       => 'Producto Duplicado',
        'descripcion'  => '',
        'id_categoria' => 1,
        'precio'       => 10000,
        'stock_actual' => 2,
        'stock_minimo' => 1,
    ], 1);
    assert_true('CP-04', 'RN-01: Bloqueo de codigo duplicado', $dup['ok'] === false);

    // CP-05: Regla RN-02 - Rechazar precio y stock negativos
    $neg = crear_producto($pdo, [
        'codigo'       => 'TST-NEG',
        'nombre'       => 'Producto Negativo',
        'descripcion'  => '',
        'id_categoria' => 1,
        'precio'       => -5000,
        'stock_actual' => -3,
        'stock_minimo' => -1,
    ], 1);
    assert_true('CP-05', 'RN-02: Bloqueo de precio, stock actual y minimo negativos', $neg['ok'] === false && count($neg['errores']) >= 3);

    // CP-06: Busqueda por codigo y nombre
    $busq = buscar_productos($pdo, ['q' => $codigoTest, 'estado' => 'activos']);
    assert_true('CP-06', 'Busqueda de producto por codigo', count($busq) === 1 && $busq[0]['codigo'] === $codigoTest);

    // CP-07: Regla RN-03 y RN-06 - Entrada actualiza stock automaticamente (10 -> 15)
    $ent = registrar_movimiento($pdo, $idTest, 'entrada', 5, 'Reposicion de prueba', 1);
    assert_true('CP-07', 'RN-03/RN-06: Entrada suma stock automaticamente (10 -> 15)', $ent['ok'] === true && $ent['stock_nuevo'] === 15);

    // CP-08: Regla RN-06 + RF-08 - Salida valida dispara alerta de stock bajo (15 -> 3 < 5)
    $sal = registrar_movimiento($pdo, $idTest, 'salida', 12, 'Venta de prueba', 1);
    assert_true('CP-08', 'RN-06/RF-08: Salida actualiza stock (15 -> 3) y activa alerta bajo minimo', $sal['ok'] === true && $sal['stock_nuevo'] === 3 && $sal['alerta_bajo'] === true);

    // CP-09: Regla RN-02 - Rechazar movimiento con cantidad negativa o cero
    $movNeg = registrar_movimiento($pdo, $idTest, 'entrada', -4, 'Invalido', 1);
    $movCero = registrar_movimiento($pdo, $idTest, 'salida', 0, 'Invalido', 1);
    assert_true('CP-09', 'RN-02: Rechazo de cantidad negativa o cero en movimientos', $movNeg['ok'] === false && $movCero['ok'] === false);

    // CP-10: Regla RN-04 - Salida mayor al stock disponible bloqueada (3 - 50 -> rechazado)
    $salExceso = registrar_movimiento($pdo, $idTest, 'salida', 50, 'Exceso de stock', 1);
    $prodCheck = obtener_producto_por_id($pdo, $idTest);
    assert_true(
        'CP-10',
        'RN-04: Bloqueo de salida que dejaria stock bajo cero (stock intacto en 3)',
        $salExceso['ok'] === false && (int) $prodCheck['stock_actual'] === 3
    );

    // CP-11: Caso limite - Salida exacta que deja stock en 0 es valida (3 -> 0)
    $salLimite = registrar_movimiento($pdo, $idTest, 'salida', 3, 'Liquidacion exacta a cero', 1);
    assert_true('CP-11', 'Limite: Salida exacta deja stock en 0 y mantiene alerta de stock bajo', $salLimite['ok'] === true && $salLimite['stock_nuevo'] === 0 && $salLimite['alerta_bajo'] === true);

    // CP-12: Regla RN-05 - Borrado logico preserva historial y FK impide DELETE fisico
    $desact = cambiar_estado_producto($pdo, $idTest, 'inactivo');
    $deleteBloqueado = false;
    try {
        $pdo->prepare('DELETE FROM productos WHERE id_producto = :id')->execute([':id' => $idTest]);
    } catch (PDOException $e) {
        $deleteBloqueado = true;
    }
    $kardex = obtener_kardex_producto($pdo, $idTest);
    assert_true(
        'CP-12',
        'RN-05: Desactivacion logica preserva movimientos y FK bloquea DELETE fisico',
        $desact['ok'] === true && $deleteBloqueado === true && count($kardex['movimientos']) === 4
    );

    // CP-13: Movimiento sobre producto desactivado es rechazado
    $movInactivo = registrar_movimiento($pdo, $idTest, 'entrada', 2, 'No deberia permitir', 1);
    assert_true('CP-13', 'Bloqueo de movimientos sobre producto desactivado', $movInactivo['ok'] === false);

    // CP-14: Edicion de producto actualiza precio y descripcion correctamente
    $edit = actualizar_producto($pdo, $idTest, [
        'codigo'       => $codigoTest,
        'nombre'       => 'Teclado Prueba Editado',
        'descripcion'  => 'Descripcion actualizada',
        'id_categoria' => 1,
        'precio'       => 39990,
        'stock_actual' => 0,
        'stock_minimo' => 4,
    ], 1);
    $prodEditado = obtener_producto_por_id($pdo, $idTest);
    assert_true('CP-14', 'Edicion actualiza precio y datos correctamente', $edit['ok'] === true && (float) $prodEditado['precio'] === 39990.0);
} finally {
    // Limpieza ordenada de datos temporales para dejar la BD intacta para el video
    foreach ($testProductIds as $id) {
        $pdo->prepare('DELETE FROM movimientos WHERE id_producto = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM productos WHERE id_producto = :id')->execute([':id' => $id]);
    }
}

echo "------------------------------------------------------------------" . PHP_EOL;
echo "Resultado: {$passed} aprobadas, {$failed} fallidas." . PHP_EOL;
echo "==================================================================" . PHP_EOL;

exit($failed === 0 ? 0 : 1);
