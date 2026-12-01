-- ============================================================================
-- TecnoStock - Sistema de Inventario Web
-- Base de datos relacional (MySQL 8 / MariaDB 10.4+)
-- Script 100% reproducible: crea esquema, restricciones, indices y datos base
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';

CREATE DATABASE IF NOT EXISTS tecnostock_inventario
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tecnostock_inventario;

-- Limpieza controlada para reconstruccion limpia
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS movimientos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Tabla: usuarios
-- Almacena a los encargados de inventario autorizados a operar el sistema.
-- ----------------------------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    correo     VARCHAR(120) NOT NULL,
    clave      VARCHAR(255) NOT NULL,
    estado     ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    creado_en  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_correo UNIQUE (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla: categorias
-- Clasifica los accesorios tecnologicos del catalogo de TecnoStock.
-- ----------------------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  VARCHAR(255) NOT NULL DEFAULT '',
    estado       ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    creado_en    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabla: productos
-- Catalogo principal. Reglas de integridad:
--  - Codigo unico (uq_productos_codigo)
--  - Precio, stock_actual y stock_minimo no negativos (CHECK)
--  - Relacion estricta con categorias (ON DELETE RESTRICT)
-- ----------------------------------------------------------------------------
CREATE TABLE productos (
    id_producto    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo         VARCHAR(30)    NOT NULL,
    nombre         VARCHAR(120)   NOT NULL,
    descripcion    TEXT           NULL,
    precio         DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    stock_actual   INT            NOT NULL DEFAULT 0,
    stock_minimo   INT            NOT NULL DEFAULT 0,
    estado         ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    id_categoria   INT UNSIGNED   NOT NULL,
    creado_en      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_productos_codigo UNIQUE (codigo),
    CONSTRAINT chk_productos_precio CHECK (precio >= 0),
    CONSTRAINT chk_productos_stock_actual CHECK (stock_actual >= 0),
    CONSTRAINT chk_productos_stock_minimo CHECK (stock_minimo >= 0),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias (id_categoria)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_productos_nombre ON productos (nombre);
CREATE INDEX idx_productos_categoria_estado ON productos (id_categoria, estado);

-- ----------------------------------------------------------------------------
-- 4. Tabla: movimientos
-- Historial auditable (Kardex) de entradas y salidas de inventario.
--  - ON DELETE RESTRICT impide eliminar fisicamente productos con historial.
--  - stock_anterior y stock_resultante permiten auditar cada cambio exacto.
-- ----------------------------------------------------------------------------
CREATE TABLE movimientos (
    id_movimiento    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha_hora       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo             ENUM('entrada', 'salida') NOT NULL,
    cantidad         INT          NOT NULL,
    stock_anterior   INT          NOT NULL DEFAULT 0,
    stock_resultante INT          NOT NULL DEFAULT 0,
    observacion      VARCHAR(255) NOT NULL DEFAULT '',
    id_producto      INT UNSIGNED NOT NULL,
    id_usuario       INT UNSIGNED NOT NULL,
    CONSTRAINT chk_movimientos_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_movimientos_stock_ant CHECK (stock_anterior >= 0),
    CONSTRAINT chk_movimientos_stock_res CHECK (stock_resultante >= 0),
    CONSTRAINT fk_movimientos_producto
        FOREIGN KEY (id_producto) REFERENCES productos (id_producto)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_movimientos_producto_fecha ON movimientos (id_producto, fecha_hora);
CREATE INDEX idx_movimientos_tipo_fecha ON movimientos (tipo, fecha_hora);

-- ============================================================================
-- DATOS INICIALES DE DEMOSTRACION (Consistentes matematicamente)
-- Credenciales de acceso:
--   Encargado: encargado@tecnostock.cl / Tecno2026*
--   Bodega:    bodega@tecnostock.cl    / Bodega2026*
-- ============================================================================

INSERT INTO usuarios (id_usuario, nombre, correo, clave, estado) VALUES
(1, 'Camila Rojas (Encargada)', 'encargado@tecnostock.cl', '$2y$10$6h5oII4zT8Qd71vWWMRNaebhVOi00ZJJy/ZdDVYVUuLuRi1InBdIW', 'activo'),
(2, 'Matias Vera (Bodega)',     'bodega@tecnostock.cl',    '$2y$10$wxB9smJMDaBFsmv83PaAF..NpNJ41DM/UlMjgUYLEjIQvUPCED9xW', 'activo');

INSERT INTO categorias (id_categoria, nombre, descripcion, estado) VALUES
(1, 'Perifericos',          'Teclados, mouse, webcams y accesorios de escritorio.', 'activo'),
(2, 'Audio',                'Audifonos inalambricos, manos libres y microfonos.',   'activo'),
(3, 'Cables y Adaptadores', 'Cables USB-C, HDMI, hubs multipuerto y conversores.',  'activo'),
(4, 'Almacenamiento',       'Unidades SSD externas, pendrives y tarjetas microSD.', 'activo'),
(5, 'Carga y Energia',      'Cargadores GaN, regletas inteligentes y power banks.', 'activo');

INSERT INTO productos (id_producto, codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
(1, 'AUD-101', 'Audifonos Bluetooth BassPro',     'Cancelacion pasiva de ruido, bateria de 30 horas y carga USB-C.',         29990.00, 11,  6, 'activo',   2),
(2, 'MOU-204', 'Mouse Inalambrico ErgoPro',       'Sensor optico 2400 DPI, conexion dual Bluetooth y receptor USB.',       18990.00,  3,  8, 'activo',   1),
(3, 'CAB-305', 'Cable USB-C Carga Rapida 100W',   'Cable trenzado de nailon de 2 metros compatible con Power Delivery.',    8990.00, 19, 10, 'activo',   3),
(4, 'CAR-410', 'Cargador GaN 65W Doble Puerto',   'Compacto con salida USB-C PD + USB-A para notebook y smartphone.',      24990.00,  2,  5, 'activo',   5),
(5, 'SSD-512', 'SSD Externo Portatil 1TB',        'Carcasa de aluminio USB 3.2 Gen 2 hasta 1050 MB/s.',                    79990.00,  6,  4, 'activo',   4),
(6, 'HUB-602', 'Hub USB-C 7 en 1 HDMI 4K',        'Incluye HDMI 4K, 3x USB 3.0, lector SD/microSD y PD 100W.',             32990.00,  6,  5, 'activo',   3),
(7, 'WEB-708', 'Webcam Full HD 1080p',            'Microfono integrado con reduccion de ruido y cubierta de privacidad.',  34990.00,  6,  4, 'activo',   1),
(8, 'PWR-801', 'Power Bank 10000mAh Ed. 2024',    'Modelo descontinuado reemplazado por linea GaN 2026.',                  15990.00,  0,  5, 'inactivo', 5);

INSERT INTO movimientos (fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto, id_usuario) VALUES
(DATE_SUB(NOW(), INTERVAL 7 DAY), 'entrada', 15,  0, 15, 'Recepcion inicial de proveedor TecnoImport',    1, 1),
(DATE_SUB(NOW(), INTERVAL 6 DAY), 'entrada', 12,  0, 12, 'Compra lote apertura catalogo perifericos',     2, 1),
(DATE_SUB(NOW(), INTERVAL 6 DAY), 'entrada', 25,  0, 25, 'Reposicion mayorista cables USB-C',             3, 2),
(DATE_SUB(NOW(), INTERVAL 5 DAY), 'entrada', 10,  0, 10, 'Ingreso cargadores GaN factura #4412',          4, 1),
(DATE_SUB(NOW(), INTERVAL 5 DAY), 'entrada',  8,  0,  8, 'Ingreso almacenamiento SSD 1TB',                5, 1),
(DATE_SUB(NOW(), INTERVAL 4 DAY), 'entrada',  9,  0,  9, 'Stock inicial hubs multipuerto',                6, 2),
(DATE_SUB(NOW(), INTERVAL 4 DAY), 'entrada',  7,  0,  7, 'Compra lote webcams oficina hibrida',           7, 1),
(DATE_SUB(NOW(), INTERVAL 4 DAY), 'entrada',  6,  0,  6, 'Saldo inicial power bank modelo anterior',      8, 1),
(DATE_SUB(NOW(), INTERVAL 3 DAY), 'salida',   4, 15, 11, 'Despacho pedido web #1021',                     1, 1),
(DATE_SUB(NOW(), INTERVAL 2 DAY), 'salida',   9, 12,  3, 'Venta corporativa oficina centro (stock bajo)', 2, 1),
(DATE_SUB(NOW(), INTERVAL 2 DAY), 'salida',   6, 25, 19, 'Ventas mostrador semana 1',                     3, 2),
(DATE_SUB(NOW(), INTERVAL 1 DAY), 'salida',   8, 10,  2, 'Pedido urgente clientes e-commerce',            4, 1),
(DATE_SUB(NOW(), INTERVAL 1 DAY), 'salida',   2,  8,  6, 'Venta estudio de diseno grafico',               5, 2),
(DATE_SUB(NOW(), INTERVAL 1 DAY), 'salida',   3,  9,  6, 'Despacho pedido web #1048',                     6, 1),
(DATE_SUB(NOW(), INTERVAL 6 HOUR),'salida',   1,  7,  6, 'Venta unidad mostrador',                        7, 1),
(DATE_SUB(NOW(), INTERVAL 5 HOUR),'salida',   6,  6,  0, 'Liquidacion total antes de desactivar modelo',  8, 1);
