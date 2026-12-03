<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/**
 * Capa de servicios de inventario para TecnoStock.
 * Centraliza todas las reglas de negocio, consultas preparadas PDO
 * y transacciones atomicas para mantener la integridad del stock.
 */

function obtener_categorias(PDO $pdo, bool $soloActivas = false): array
{
    $sql = 'SELECT c.id_categoria, c.nombre, c.descripcion, c.estado,
                   COUNT(p.id_producto) AS total_productos
            FROM categorias c
            LEFT JOIN productos p ON p.id_categoria = c.id_categoria';
    if ($soloActivas) {
        $sql .= " WHERE c.estado = 'activo'";
    }
    $sql .= ' GROUP BY c.id_categoria ORDER BY c.nombre ASC';

    return $pdo->query($sql)->fetchAll();
}

function contar_productos_stock_bajo(PDO $pdo): int
{
    $stmt = $pdo->query(
        "SELECT COUNT(*) FROM productos
         WHERE estado = 'activo' AND stock_actual < stock_minimo"
    );
    return (int) $stmt->fetchColumn();
}

function obtener_resumen_dashboard(PDO $pdo): array
{
    $totales = $pdo->query(
        "SELECT
            SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) AS productos_activos,
            SUM(CASE WHEN estado = 'inactivo' THEN 1 ELSE 0 END) AS productos_inactivos,
            SUM(CASE WHEN estado = 'activo' AND stock_actual < stock_minimo THEN 1 ELSE 0 END) AS stock_bajo,
            COALESCE(SUM(CASE WHEN estado = 'activo' THEN stock_actual ELSE 0 END), 0) AS unidades_totales,
            COALESCE(SUM(CASE WHEN estado = 'activo' THEN precio * stock_actual ELSE 0 END), 0) AS valor_inventario
         FROM productos"
    )->fetch();

    $movHoy = (int) $pdo->query(
        'SELECT COUNT(*) FROM movimientos WHERE DATE(fecha_hora) = CURDATE()'
    )->fetchColumn();

    $criticos = $pdo->query(
        "SELECT p.id_producto, p.codigo, p.nombre, p.stock_actual, p.stock_minimo,
                c.nombre AS categoria
         FROM productos p
         INNER JOIN categorias c ON c.id_categoria = p.id_categoria
         WHERE p.estado = 'activo' AND p.stock_actual < p.stock_minimo
         ORDER BY (p.stock_actual - p.stock_minimo) ASC, p.nombre ASC"
    )->fetchAll();

    $ultimosMovs = $pdo->query(
        'SELECT m.id_movimiento, m.fecha_hora, m.tipo, m.cantidad,
                m.stock_anterior, m.stock_resultante, m.observacion,
                p.codigo AS producto_codigo, p.nombre AS producto_nombre,
                u.nombre AS usuario_nombre
         FROM movimientos m
         INNER JOIN productos p ON p.id_producto = m.id_producto
         INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
         ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
         LIMIT 6'
    )->fetchAll();

    $porCategoria = $pdo->query(
        "SELECT c.nombre,
                COUNT(p.id_producto) AS productos,
                COALESCE(SUM(p.stock_actual), 0) AS unidades,
                SUM(CASE WHEN p.stock_actual < p.stock_minimo THEN 1 ELSE 0 END) AS criticos
         FROM categorias c
         LEFT JOIN productos p ON p.id_categoria = c.id_categoria AND p.estado = 'activo'
         WHERE c.estado = 'activo'
         GROUP BY c.id_categoria
         ORDER BY unidades DESC, c.nombre ASC"
    )->fetchAll();

    return [
        'productos_activos'   => (int) ($totales['productos_activos'] ?? 0),
        'productos_inactivos' => (int) ($totales['productos_inactivos'] ?? 0),
        'stock_bajo'          => (int) ($totales['stock_bajo'] ?? 0),
        'unidades_totales'    => (int) ($totales['unidades_totales'] ?? 0),
        'valor_inventario'    => (float) ($totales['valor_inventario'] ?? 0),
        'movimientos_hoy'     => $movHoy,
        'productos_criticos'  => $criticos,
        'ultimos_movimientos' => $ultimosMovs,
        'por_categoria'       => $porCategoria,
    ];
}

function buscar_productos(PDO $pdo, array $filtros = []): array
{
    $sql = 'SELECT p.id_producto, p.codigo, p.nombre, p.descripcion, p.precio,
                   p.stock_actual, p.stock_minimo, p.estado, p.id_categoria,
                   c.nombre AS categoria_nombre,
                   (SELECT COUNT(*) FROM movimientos m WHERE m.id_producto = p.id_producto) AS total_movimientos
            FROM productos p
            INNER JOIN categorias c ON c.id_categoria = p.id_categoria
            WHERE 1 = 1';
    $params = [];

    $q = trim((string) ($filtros['q'] ?? ''));
    if ($q !== '') {
        $sql .= ' AND (p.nombre LIKE :q1 OR p.codigo LIKE :q2 OR c.nombre LIKE :q3)';
        $like = '%' . $q . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
    }

    $idCategoria = filter_var($filtros['categoria'] ?? '', FILTER_VALIDATE_INT);
    if ($idCategoria !== false && $idCategoria > 0) {
        $sql .= ' AND p.id_categoria = :id_categoria';
        $params[':id_categoria'] = $idCategoria;
    }

    $estado = (string) ($filtros['estado'] ?? 'activos');
    if ($estado === 'activos') {
        $sql .= " AND p.estado = 'activo'";
    } elseif ($estado === 'inactivos') {
        $sql .= " AND p.estado = 'inactivo'";
    }

    if (!empty($filtros['solo_critico'])) {
        $sql .= " AND p.estado = 'activo' AND p.stock_actual < p.stock_minimo";
    }

    $sql .= " ORDER BY (p.estado = 'activo' AND p.stock_actual < p.stock_minimo) DESC, p.estado ASC, p.nombre ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtener_producto_por_id(PDO $pdo, int $idProducto): ?array
{
    $stmt = $pdo->prepare(
        'SELECT p.*, c.nombre AS categoria_nombre,
                (SELECT COUNT(*) FROM movimientos m WHERE m.id_producto = p.id_producto) AS total_movimientos
         FROM productos p
         INNER JOIN categorias c ON c.id_categoria = p.id_categoria
         WHERE p.id_producto = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $idProducto]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Crea un producto nuevo validando todas las reglas de negocio en servidor.
 * Reglas: codigo unico, precio >= 0, stock_actual >= 0, stock_minimo >= 0.
 * Si stock_actual > 0, registra automaticamente un movimiento inicial auditable.
 */
function crear_producto(PDO $pdo, array $datos, int $idUsuario): array
{
    $errores = [];

    $codigo       = strtoupper(trim((string) ($datos['codigo'] ?? '')));
    $nombre       = trim((string) ($datos['nombre'] ?? ''));
    $descripcion  = trim((string) ($datos['descripcion'] ?? ''));
    $idCategoria  = filter_var($datos['id_categoria'] ?? '', FILTER_VALIDATE_INT);
    $precio       = validar_precio_no_negativo($datos['precio'] ?? null);
    $stockActual  = validar_entero_no_negativo($datos['stock_actual'] ?? null);
    $stockMinimo  = validar_entero_no_negativo($datos['stock_minimo'] ?? null);

    if ($codigo === '' || !preg_match('/^[A-Z0-9\-_]{2,30}$/', $codigo)) {
        $errores[] = 'El codigo es obligatorio (2 a 30 caracteres: letras, numeros, guion o guion bajo).';
    }
    if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
        $errores[] = 'El nombre del producto es obligatorio (entre 2 y 120 caracteres).';
    }
    if ($idCategoria === false || $idCategoria <= 0) {
        $errores[] = 'Debes seleccionar una categoria valida.';
    }
    if ($precio === null) {
        $errores[] = 'El precio debe ser un numero valido y no puede ser negativo.';
    }
    if ($stockActual === null) {
        $errores[] = 'El stock actual debe ser un numero entero igual o mayor a 0.';
    }
    if ($stockMinimo === null) {
        $errores[] = 'El stock minimo debe ser un numero entero igual o mayor a 0.';
    }

    if (empty($errores)) {
        // Verificar categoria existente y activa
        $catStmt = $pdo->prepare("SELECT id_categoria FROM categorias WHERE id_categoria = :id AND estado = 'activo'");
        $catStmt->execute([':id' => $idCategoria]);
        if (!$catStmt->fetch()) {
            $errores[] = 'La categoria seleccionada no existe o esta inactiva.';
        }

        // Regla de negocio: el codigo de producto no puede repetirse
        $dupStmt = $pdo->prepare('SELECT id_producto FROM productos WHERE codigo = :codigo LIMIT 1');
        $dupStmt->execute([':codigo' => $codigo]);
        if ($dupStmt->fetch()) {
            $errores[] = "El codigo '{$codigo}' ya esta registrado en el catalogo. Cada producto debe tener un codigo unico.";
        }
    }

    if (!empty($errores)) {
        return ['ok' => false, 'errores' => $errores];
    }

    try {
        $pdo->beginTransaction();

        $insert = $pdo->prepare(
            "INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria)
             VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, 'activo', :id_categoria)"
        );
        $insert->execute([
            ':codigo'       => $codigo,
            ':nombre'       => $nombre,
            ':descripcion'  => $descripcion,
            ':precio'       => $precio,
            ':stock_actual' => $stockActual,
            ':stock_minimo' => $stockMinimo,
            ':id_categoria' => $idCategoria,
        ]);

        $idProducto = (int) $pdo->lastInsertId();

        // Si el producto nace con stock inicial > 0, se registra trazabilidad en movimientos
        if ($stockActual > 0) {
            $mov = $pdo->prepare(
                "INSERT INTO movimientos (fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario)
                 VALUES (NOW(), 'entrada', :cantidad, 0, :stock_resultante, 'Stock inicial al registrar producto', :id_producto, :id_usuario)"
            );
            $mov->execute([
                ':cantidad'         => $stockActual,
                ':stock_resultante' => $stockActual,
                ':id_producto'      => $idProducto,
                ':id_usuario'       => $idUsuario,
            ]);
        }

        $pdo->commit();

        return [
            'ok'          => true,
            'id_producto' => $idProducto,
            'codigo'      => $codigo,
            'stock_bajo'  => $stockActual < $stockMinimo,
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
            return ['ok' => false, 'errores' => ["El codigo '{$codigo}' ya existe en el inventario."]];
        }
        error_log('[TecnoStock crear_producto] ' . $e->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo registrar el producto por un error interno.']];
    }
}

/**
 * Actualiza los datos de un producto existente.
 * Si se modifica stock_actual desde la edicion, registra el ajuste en movimientos
 * para mantener trazabilidad total del inventario.
 */
function actualizar_producto(PDO $pdo, int $idProducto, array $datos, int $idUsuario): array
{
    $actual = obtener_producto_por_id($pdo, $idProducto);
    if (!$actual) {
        return ['ok' => false, 'errores' => ['El producto solicitado no existe.']];
    }

    $errores = [];
    $codigo      = strtoupper(trim((string) ($datos['codigo'] ?? $actual['codigo'])));
    $nombre      = trim((string) ($datos['nombre'] ?? ''));
    $descripcion = trim((string) ($datos['descripcion'] ?? ''));
    $idCategoria = filter_var($datos['id_categoria'] ?? '', FILTER_VALIDATE_INT);
    $precio      = validar_precio_no_negativo($datos['precio'] ?? null);
    $stockActual = validar_entero_no_negativo($datos['stock_actual'] ?? null);
    $stockMinimo = validar_entero_no_negativo($datos['stock_minimo'] ?? null);

    if ($codigo === '' || !preg_match('/^[A-Z0-9\-_]{2,30}$/', $codigo)) {
        $errores[] = 'El codigo es obligatorio (2 a 30 caracteres alfanumericos o guiones).';
    }
    if ($nombre === '' || mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
        $errores[] = 'El nombre del producto es obligatorio (entre 2 y 120 caracteres).';
    }
    if ($idCategoria === false || $idCategoria <= 0) {
        $errores[] = 'Debes seleccionar una categoria valida.';
    }
    if ($precio === null) {
        $errores[] = 'El precio no puede ser negativo.';
    }
    if ($stockActual === null) {
        $errores[] = 'El stock actual no puede ser negativo.';
    }
    if ($stockMinimo === null) {
        $errores[] = 'El stock minimo no puede ser negativo.';
    }

    if (empty($errores)) {
        $catStmt = $pdo->prepare('SELECT id_categoria FROM categorias WHERE id_categoria = :id');
        $catStmt->execute([':id' => $idCategoria]);
        if (!$catStmt->fetch()) {
            $errores[] = 'La categoria seleccionada no existe.';
        }

        $dupStmt = $pdo->prepare(
            'SELECT id_producto FROM productos WHERE codigo = :codigo AND id_producto <> :id LIMIT 1'
        );
        $dupStmt->execute([':codigo' => $codigo, ':id' => $idProducto]);
        if ($dupStmt->fetch()) {
            $errores[] = "Ya existe otro producto con el codigo '{$codigo}'.";
        }
    }

    if (!empty($errores)) {
        return ['ok' => false, 'errores' => $errores];
    }

    try {
        $pdo->beginTransaction();

        // Bloqueamos fila para evitar condiciones de carrera si cambio stock_actual
        $lock = $pdo->prepare('SELECT stock_actual FROM productos WHERE id_producto = :id FOR UPDATE');
        $lock->execute([':id' => $idProducto]);
        $stockPrevio = (int) $lock->fetchColumn();

        $upd = $pdo->prepare(
            'UPDATE productos
             SET codigo = :codigo,
                 nombre = :nombre,
                 descripcion = :descripcion,
                 precio = :precio,
                 stock_actual = :stock_actual,
                 stock_minimo = :stock_minimo,
                 id_categoria = :id_categoria
             WHERE id_producto = :id'
        );
        $upd->execute([
            ':codigo'       => $codigo,
            ':nombre'       => $nombre,
            ':descripcion'  => $descripcion,
            ':precio'       => $precio,
            ':stock_actual' => $stockActual,
            ':stock_minimo' => $stockMinimo,
            ':id_categoria' => $idCategoria,
            ':id'           => $idProducto,
        ]);

        // Si el encargado ajusto la cantidad desde el formulario de edicion, se documenta el ajuste
        $diferencia = $stockActual - $stockPrevio;
        if ($diferencia !== 0) {
            $tipoAjuste = $diferencia > 0 ? 'entrada' : 'salida';
            $mov = $pdo->prepare(
                'INSERT INTO movimientos (fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario)
                 VALUES (NOW(), :tipo, :cantidad, :stock_ant, :stock_res, :obs, :id_producto, :id_usuario)'
            );
            $mov->execute([
                ':tipo'        => $tipoAjuste,
                ':cantidad'    => abs($diferencia),
                ':stock_ant'   => $stockPrevio,
                ':stock_res'   => $stockActual,
                ':obs'         => 'Ajuste manual desde edicion de producto',
                ':id_producto' => $idProducto,
                ':id_usuario'  => $idUsuario,
            ]);
        }

        $pdo->commit();
        return ['ok' => true, 'stock_bajo' => $stockActual < $stockMinimo];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[TecnoStock actualizar_producto] ' . $e->getMessage());
        return ['ok' => false, 'errores' => ['No se pudo actualizar el producto.']];
    }
}

/**
 * Borrado logico: desactiva o reactiva un producto sin eliminar fisicamente
 * su registro ni perder el historial de movimientos.
 */
function cambiar_estado_producto(PDO $pdo, int $idProducto, string $nuevoEstado): array
{
    if (!in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
        return ['ok' => false, 'error' => 'Estado no permitido.'];
    }

    $producto = obtener_producto_por_id($pdo, $idProducto);
    if (!$producto) {
        return ['ok' => false, 'error' => 'Producto no encontrado.'];
    }

    $stmt = $pdo->prepare('UPDATE productos SET estado = :estado WHERE id_producto = :id');
    $stmt->execute([
        ':estado' => $nuevoEstado,
        ':id'     => $idProducto,
    ]);

    return [
        'ok'                => true,
        'producto'          => $producto['nombre'],
        'codigo'            => $producto['codigo'],
        'total_movimientos' => (int) $producto['total_movimientos'],
    ];
}

/**
 * Registra una entrada o salida de inventario de forma atomica con PDO.
 * Reglas de negocio aplicadas en servidor:
 *  - Cantidad debe ser entero positivo (> 0).
 *  - El producto debe existir y estar activo.
 *  - Una salida nunca puede dejar el stock bajo cero.
 *  - Registra fecha/hora, tipo, cantidad, producto y usuario responsable.
 *  - Actualiza automaticamente stock_actual dentro de la misma transaccion.
 */
function registrar_movimiento(
    PDO $pdo,
    int $idProducto,
    string $tipo,
    mixed $cantidadRaw,
    string $observacion,
    int $idUsuario
): array {
    $errores = [];

    if ($idProducto <= 0) {
        $errores[] = 'Debes seleccionar un producto.';
    }
    if (!in_array($tipo, ['entrada', 'salida'], true)) {
        $errores[] = 'El tipo de movimiento debe ser entrada o salida.';
    }

    $cantidad = filter_var($cantidadRaw, FILTER_VALIDATE_INT);
    if ($cantidad === false || $cantidad <= 0) {
        $errores[] = 'La cantidad del movimiento debe ser un numero entero mayor que cero (no puede ser negativa ni cero).';
    }

    $obsLimpia = trim($observacion);
    if (mb_strlen($obsLimpia) > 255) {
        $errores[] = 'La observacion no puede superar los 255 caracteres.';
    }

    if (!empty($errores)) {
        return ['ok' => false, 'errores' => $errores];
    }

    try {
        $pdo->beginTransaction();

        // Bloqueo pesimista FOR UPDATE para garantizar consistencia del stock
        $stmt = $pdo->prepare(
            'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo, estado
             FROM productos
             WHERE id_producto = :id
             FOR UPDATE'
        );
        $stmt->execute([':id' => $idProducto]);
        $producto = $stmt->fetch();

        if (!$producto) {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['El producto seleccionado no existe.']];
        }

        if ($producto['estado'] !== 'activo') {
            $pdo->rollBack();
            return ['ok' => false, 'errores' => ['No se pueden registrar movimientos sobre un producto desactivado.']];
        }

        $stockAnterior = (int) $producto['stock_actual'];
        $stockMinimo   = (int) $producto['stock_minimo'];
        $cantidadInt   = (int) $cantidad;

        // Regla de negocio: una salida no puede dejar el stock bajo cero
        if ($tipo === 'salida' && $cantidadInt > $stockAnterior) {
            $pdo->rollBack();
            return [
                'ok'      => false,
                'errores' => [
                    "Operacion rechazada: la salida solicitada ({$cantidadInt} u.) supera el stock disponible ({$stockAnterior} u.) para {$producto['codigo']}. El stock no puede quedar bajo cero.",
                ],
            ];
        }

        $stockNuevo = $tipo === 'entrada'
            ? $stockAnterior + $cantidadInt
            : $stockAnterior - $cantidadInt;

        $insMov = $pdo->prepare(
            'INSERT INTO movimientos (fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario)
             VALUES (NOW(), :tipo, :cantidad, :stock_ant, :stock_res, :obs, :id_producto, :id_usuario)'
        );
        $insMov->execute([
            ':tipo'        => $tipo,
            ':cantidad'    => $cantidadInt,
            ':stock_ant'   => $stockAnterior,
            ':stock_res'   => $stockNuevo,
            ':obs'         => $obsLimpia !== '' ? $obsLimpia : ($tipo === 'entrada' ? 'Ingreso de mercaderia' : 'Salida de inventario'),
            ':id_producto' => $idProducto,
            ':id_usuario'  => $idUsuario,
        ]);

        $updProd = $pdo->prepare(
            'UPDATE productos SET stock_actual = :stock_nuevo WHERE id_producto = :id'
        );
        $updProd->execute([
            ':stock_nuevo' => $stockNuevo,
            ':id'          => $idProducto,
        ]);

        $pdo->commit();

        return [
            'ok'             => true,
            'id_movimiento'  => (int) $pdo->lastInsertId(),
            'codigo'         => $producto['codigo'],
            'nombre'         => $producto['nombre'],
            'tipo'           => $tipo,
            'cantidad'       => $cantidadInt,
            'stock_anterior' => $stockAnterior,
            'stock_nuevo'    => $stockNuevo,
            'stock_minimo'   => $stockMinimo,
            'alerta_bajo'    => $stockNuevo < $stockMinimo,
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[TecnoStock registrar_movimiento] ' . $e->getMessage());
        return ['ok' => false, 'errores' => ['Ocurrio un error al registrar el movimiento.']];
    }
}

function listar_movimientos(PDO $pdo, array $filtros = [], int $limite = 100): array
{
    $sql = 'SELECT m.id_movimiento, m.fecha_hora, m.tipo, m.cantidad,
                   m.stock_anterior, m.stock_resultante, m.observacion,
                   p.id_producto, p.codigo AS producto_codigo, p.nombre AS producto_nombre,
                   u.nombre AS usuario_nombre
            FROM movimientos m
            INNER JOIN productos p ON p.id_producto = m.id_producto
            INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
            WHERE 1 = 1';
    $params = [];

    $tipo = (string) ($filtros['tipo'] ?? '');
    if (in_array($tipo, ['entrada', 'salida'], true)) {
        $sql .= ' AND m.tipo = :tipo';
        $params[':tipo'] = $tipo;
    }

    $idProducto = filter_var($filtros['producto'] ?? '', FILTER_VALIDATE_INT);
    if ($idProducto !== false && $idProducto > 0) {
        $sql .= ' AND m.id_producto = :id_producto';
        $params[':id_producto'] = $idProducto;
    }

    $sql .= ' ORDER BY m.fecha_hora DESC, m.id_movimiento DESC LIMIT ' . max(1, min(500, $limite));

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function obtener_kardex_producto(PDO $pdo, int $idProducto): ?array
{
    $producto = obtener_producto_por_id($pdo, $idProducto);
    if (!$producto) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT m.id_movimiento, m.fecha_hora, m.tipo, m.cantidad,
                m.stock_anterior, m.stock_resultante, m.observacion,
                u.nombre AS usuario_nombre
         FROM movimientos m
         INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
         WHERE m.id_producto = :id
         ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
         LIMIT 30'
    );
    $stmt->execute([':id' => $idProducto]);

    return [
        'producto'    => $producto,
        'movimientos' => $stmt->fetchAll(),
    ];
}
