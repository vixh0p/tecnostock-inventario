# TecnoStock · Sistema Web de Inventario

> **Video explicativo (04:58):** [Ver / descargar `Video_TecnoStock_Final.mp4` (Release v1.0)](https://github.com/vixh0p/tecnostock-inventario/releases/tag/v1.0)

Aplicación web conectada a base de datos relacional (**PHP 8 + PDO + MySQL + HTML5/Bootstrap 5 + JavaScript**) desarrollada para resolver el control de catálogo y existencias del emprendimiento **TecnoStock**, sin dependencias de frameworks complejos.

---

## 1. Análisis y Requerimientos

### Problema y contexto
**TecnoStock** comercializa accesorios tecnológicos y registraba su catálogo en planillas manuales, provocando códigos duplicados, errores en cantidades disponibles y falta de visibilidad sobre quiebres de stock.

### Alcance y actor principal
- **Actor:** **Encargado de inventario** (usuario no técnico autenticado).
- **Responsabilidad:** Administrar productos, categorías y movimientos de entradas/salidas con alertas oportunas de reposición y trazabilidad histórica.

### Requerimientos funcionales
| ID | Requerimiento | Implementación |
|---|---|---|
| **RF-01** | Iniciar y cerrar sesión de forma segura con usuario registrado | `login.php`, `logout.php`, `app/auth.php` |
| **RF-02** | Registrar productos con código único, nombre, categoría, descripción, precio, stock actual y stock mínimo | `producto_form.php`, `app/inventory_service.php` |
| **RF-03** | Consultar listado de productos y métricas de inventario | `index.php`, `productos.php` |
| **RF-04** | Buscar y filtrar productos por nombre, código, categoría, estado o stock crítico | `productos.php` |
| **RF-05** | Editar precio, descripción, categoría y cantidades de un producto | `producto_form.php`, `app/inventory_service.php` |
| **RF-06** | Desactivar (y reactivar) productos sin eliminación física | `producto_estado.php`, `app/inventory_service.php` |
| **RF-07** | Registrar entradas y salidas con actualización automática de stock y trazabilidad | `movimientos.php`, `producto_kardex.php` |
| **RF-08** | Mostrar alertas visuales cuando `stock_actual < stock_minimo` | `index.php`, `productos.php`, `views/partials/header.php` |
| **RF-09** | Administrar categorías del catálogo | `categorias.php` |

### Reglas de negocio y matriz de trazabilidad
| ID | Regla de negocio | Respaldo en BD (`sql/tecnostock_inventario.sql`) | Validación Cliente / Servidor | Prueba verificada |
|---|---|---|---|---|
| **RN-01** | El código de producto no puede repetirse | `CONSTRAINT uq_productos_codigo UNIQUE (codigo)` | `validaciones.js` + `crear_producto()` / `actualizar_producto()` | `CP-04` |
| **RN-02** | Precio, stock actual, stock mínimo y cantidad no pueden ser negativos | `CHECK (precio >= 0)`, `CHECK (stock_actual >= 0)`, `CHECK (stock_minimo >= 0)`, `CHECK (cantidad > 0)` | `validaciones.js` + `helpers.php` + `inventory_service.php` | `CP-05`, `CP-09` |
| **RN-03** | Todo movimiento registra fecha/hora, tipo, cantidad, producto y usuario responsable | `movimientos` con `fecha_hora`, `id_producto` (FK) e `id_usuario` (FK) | `registrar_movimiento()` toma `id_usuario` desde `$_SESSION` | `CP-07`, `CP-08` |
| **RN-04** | Una salida no puede dejar el stock bajo cero | `CHECK (stock_actual >= 0)` | Vista previa en `validaciones.js` + transacción PDO `FOR UPDATE` en `registrar_movimiento()` | `CP-10` |
| **RN-05** | Un producto con movimientos registrados se desactiva; no se elimina físicamente | `FOREIGN KEY (id_producto) ... ON DELETE RESTRICT` | `producto_estado.php` ejecuta `UPDATE estado = 'inactivo'` | `CP-12` |
| **RN-06** | El stock se actualiza automáticamente tras cada entrada o salida válida | Transacción InnoDB atómica (`movimientos` + `productos`) | `beginTransaction()` / `commit()` / `rollBack()` en `registrar_movimiento()` | `CP-07`, `CP-08`, `CP-11` |

---

## 2. Modelo de Base de Datos

El script reproducible [`sql/tecnostock_inventario.sql`](sql/tecnostock_inventario.sql) crea la base de datos `tecnostock_inventario` en `utf8mb4_unicode_ci` con motor `InnoDB` y cuatro entidades relacionadas:

- `usuarios (id_usuario PK, nombre, correo UNIQUE, clave bcrypt, estado, creado_en)`
- `categorias (id_categoria PK, nombre UNIQUE, descripcion, estado, creado_en)`
- `productos (id_producto PK, codigo UNIQUE, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria FK)`
- `movimientos (id_movimiento PK, fecha_hora, tipo, cantidad, stock_anterior, stock_resultante, observacion, id_producto FK, id_usuario FK)`

> **Justificación de atributos adicionales:** `stock_anterior` y `stock_resultante` en `movimientos` permiten desplegar un **Kardex auditable** (`10 → 3`) por producto sin recalcular históricamente toda la tabla.

---

## 3. Estructura del Proyecto

```text
tecnostock-inventario/
├── app/
│   ├── auth.php                 # Sesiones seguras, bcrypt y proteccion de rutas
│   ├── helpers.php              # Escape XSS, CSRF, flash messages y validadores
│   └── inventory_service.php    # Logica de negocio, consultas PDO y transacciones
├── config/
│   └── db.php                   # Conexion PDO a MySQL con manejo de errores
├── docs/
│   └── CASOS_DE_PRUEBA.md       # Matriz completa de pruebas (normales, error y limite)
├── public/
│   ├── css/app.css              # Estilos personalizados sobre Bootstrap 5.3
│   └── js/validaciones.js       # Validaciones inmediatas, vista previa stock y modal Kardex
├── sql/
│   └── tecnostock_inventario.sql # Script SQL completo y reproducible con datos consistentes
├── tests/
│   └── run_tests.php            # Suite de pruebas automatizadas CLI sobre MySQL real
├── video/
│   ├── planilla_caotica_tecnostock.html # Apoyo visual para la apertura del video
│   └── GUION_VIDEO_5_MIN.md             # Guion estructurado para 4:45 minutos
├── views/partials/
│   ├── header.php               # Navbar responsivo, badge alertas y modo claro/oscuro
│   └── footer.php
├── categorias.php               # Administracion de categorias
├── index.php                    # Panel de control (KPIs, alertas y ultimos movimientos)
├── login.php / logout.php       # Autenticacion segura
├── movimientos.php              # Registro de entradas/salidas e historial filtrable
├── producto_estado.php          # Borrado logico (desactivar / reactivar)
├── producto_form.php            # Alta y edicion de productos
├── producto_kardex.php          # Endpoint JSON para modal Kardex
└── productos.php                # Catalogo con busqueda, filtro Stock Critico y Kardex
```

---

## 4. Instalación y Ejecución en Local (XAMPP)

1. Copiar la carpeta `tecnostock-inventario` dentro de `C:\xampp\htdocs\`.
2. Iniciar **Apache** y **MySQL** desde el Panel de Control de XAMPP.
3. Importar `sql/tecnostock_inventario.sql` desde **phpMyAdmin** (o por consola):
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < sql\tecnostock_inventario.sql
   ```
4. Abrir en el navegador:
   - `http://localhost/tecnostock-inventario`

### Credenciales precargadas
| Rol | Correo | Contraseña |
|---|---|---|
| Encargada de inventario | `encargado@tecnostock.cl` | `Tecno2026*` |
| Bodega | `bodega@tecnostock.cl` | `Bodega2026*` |

---

## 5. Ejecución de Pruebas Automatizadas

Para verificar todas las reglas de negocio y casos límite contra MySQL real (sin dejar datos residuales):

```powershell
C:\xampp\php\php.exe tests\run_tests.php
```

El detalle de cada caso de prueba se encuentra en [`docs/CASOS_DE_PRUEBA.md`](docs/CASOS_DE_PRUEBA.md).
