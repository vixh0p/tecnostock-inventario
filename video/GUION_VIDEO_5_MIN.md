# Guion Teleprompter Corto (Segunda Pantalla) · TecnoStock · 4:15 min

> **Meta:** 100 / 100 (Nota 7,0). Ritmo tranquilo (~435 palabras, ~45 seg de margen antes de `5:00`).

---

## CHECKLIST PRE-GRABACIÓN (1 minuto)
1. **XAMPP:** Apache y MySQL en verde.
2. **VS Code (1 clic):** Doble clic en `ABRIR_VSCODE_PARA_VIDEO.bat` (`sist info`). `Ctrl + +` dos veces, `Ctrl + B`, abre Terminal, pega el **Comando Bonus** sin dar Enter y oculta con `Ctrl + J` (lo abres en `3:45`):
   ```powershell
   cls; Get-Content -Raw -Encoding UTF8 sql\tecnostock_inventario.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4; C:\xampp\php\php.exe tests\run_tests.php
   ```
3. **Navegador en MODO INCÓGNITO (`Ctrl + Shift + N`) · Zoom 125% · 4 pestañas en orden:**
   - **P1:** `http://localhost/tecnostock-inventario/video/planilla_caotica_tecnostock.html`
   - **P2:** `https://github.com/vixh0p/tecnostock-inventario` (en *Matriz de Trazabilidad* del README)
   - **P3:** `http://localhost/phpmyadmin` (BD `tecnostock_inventario`)
   - **P4:** `http://localhost/tecnostock-inventario/login.php`

---

## BLOQUE 1 · Gancho + Problema, Actor, Alcance y Trazabilidad (`0:00 – 0:35`)

**0:00 – 0:08 | EN PANTALLA:** **P1** (`planilla_caotica_tecnostock.html`). Señala `DUPLICADO` y `-3 STOCK NEGATIVO`.
> **DI:** *"Llevar un inventario en planillas genera códigos duplicados, stock negativo y cero control."*

**0:08 – 0:35 | EN PANTALLA:** **P2** (GitHub `README.md`, en Requerimientos y Matriz de Trazabilidad).
> **DI:** *"Hola, soy **[Tu Nombre]**, y creé **TecnoStock** para el **encargado de inventario**. El **alcance** cubre productos, categorías y movimientos en **XAMPP**, sin frameworks, con **HTML5, Bootstrap 5, JS, PHP 8 con PDO y MySQL**. En esta **matriz de trazabilidad** cada requerimiento (`RF-01` a `RF-09`) y regla (`RN-01` a `RN-06`) se conecta con su código, restricción SQL y prueba."*

---

## BLOQUE 2 · Base de Datos Relacional e Integridad (`0:35 – 1:00`)

**0:35 – 1:00 | EN PANTALLA:** **P3** (`phpMyAdmin`, mostrando las 4 tablas de `tecnostock_inventario` y relaciones).
> **DI:** *"En **MySQL** tengo cuatro tablas InnoDB: `usuarios`, `categorias`, `productos` y `movimientos`, con claves primarias y foráneas. Garantizamos integridad con `codigo UNIQUE`, restricciones `CHECK` no negativas y `ON DELETE RESTRICT` para no borrar productos con historial, todo en el script reproducible `tecnostock_inventario.sql`."*

---

## BLOQUE 3 · Demo Completa E2E + Pruebas de Fuego (`1:00 – 2:35`)

**1:00 – 1:12 | EN PANTALLA:** **P4** (`login.php` en Incógnito) → clic **"Rellenar"** → **"Ingresar al centro de control"**.
> **DI:** *"Probemos el flujo completo. Iniciamos sesión con clave `bcrypt` y sesiones seguras."*

**1:12 – 1:28 | EN PANTALLA:** En `index.php` muestras KPIs/barras → clic **Productos** → buscas `AUD` → limpias → clic **"Solo Stock Crítico (2)"** → clic de nuevo.
> **DI:** *"Diseñé una interfaz **Cyber-Neon** responsiva en Bootstrap con salud del catálogo, alertas y barras por categoría. En **Productos** buscamos por nombre, código o categoría y filtramos **stock crítico**."*

**1:28 – 1:52 | EN PANTALLA:** **"Nuevo producto"** → **Prueba de Fuego #1:** `TEC-001`, `Teclado HyperClick`, `Periféricos`, precio `-5000` → Registrar (error JS) → cambias a `49990`, stock `10`, mín `5` → guardas → **Editar** precio a `45990` → guardas.
> **DI:** *"Primera **prueba de fuego**: al crear `TEC-001` con precio `-5000`, JavaScript me frena al instante. Corrijo a `49990`, stock `10`, mínimo `5`, y guardo. También podemos **editar**, y si cambia el stock se registra un movimiento de ajuste automático."*

**1:52 – 2:20 | EN PANTALLA:** **Movimientos** → `TEC-001`, **Entrada `2`** → Confirmar (`10→12`) → **Prueba de Fuego #2:** **Salida `50`** → Confirmar (PHP rechaza) → **Salida `9`** → Confirmar (`12→3`, Toast rojo).
> **DI:** *"En **Movimientos**, una **entrada** de `2` sube el stock a `12`. Segunda **prueba de fuego**: intento sacar `50` y PHP lo rechaza para no quedar bajo cero. Saco `9`: baja a `3`, salta el aviso y la **alerta de stock bajo**, guardando fecha y usuario."*

**2:20 – 2:35 | EN PANTALLA:** **Productos** → ícono reloj **Kardex** de `TEC-001` → cierras → botón rojo **Desactivar** → confirmas.
> **DI:** *"Vemos su **Kardex** en vivo y lo **desactivamos por POST con CSRF**, sin borrarlo físicamente."*

---

## BLOQUE 4 · Recorrido por el Código en VS Code (`2:35 – 3:45`)

**2:35 – 2:50 | EN PANTALLA:** **VS Code · P1 `productos.php`**: señala líneas **`137–143`** (`stock_actual < stock_minimo`) y baja a **`197–201`** (`POST` + `csrf_field()`).
> **DI:** *"En `productos.php`, líneas 137 a 143, evaluamos `stock_actual < stock_minimo` para resaltar el stock bajo y escapamos con `e()`. Abajo, líneas 197 a 201, desactivamos por `POST` con `csrf_field()`."*

**2:50 – 3:05 | EN PANTALLA:** **VS Code · P2 `public/js/validaciones.js`**: señala `inicializarFormularioProducto()` (**`154–188`**) y `actualizarPreview()` (**`226–237`**).
> **DI:** *"En `validaciones.js`, `inicializarFormularioProducto()` bloquea negativos con `e.preventDefault()`, y `actualizarPreview()` en la línea 226 calcula el stock estimado en vivo."*

**3:05 – 3:18 | EN PANTALLA:** **VS Code · P3 `config/db.php`**: señala `get_pdo()` (**`18–45`**).
> **DI:** *"En `config/db.php`, `get_pdo()` conecta con `ERRMODE_EXCEPTION`, `EMULATE_PREPARES => false` para consultas preparadas nativas, y `try/catch`."*

**3:18 – 3:45 | EN PANTALLA:** **VS Code · P4 `app/inventory_service.php`**: señala `cambiar_estado_producto()` (**`389–404`**), luego `registrar_movimiento()` (**`440`**, **`455–462`**, **`482–490`**, **`496–515`**).
> **DI:** *"En `inventory_service.php`, `cambiar_estado_producto()` (línea 389) hace `UPDATE` lógico en vez de `DELETE`. Y `registrar_movimiento()` valida con `filter_var`, abre transacción PDO con `FOR UPDATE` (línea 455), hace `rollBack()` si la salida supera el stock (línea 482) y actualiza con `commit()` de forma atómica."*

---

## BLOQUE 5 · BONUS EN VIVO + GitHub y Cierre (`3:45 – 4:15`)

**3:45 – 4:03 | EN PANTALLA:** En **VS Code**, `Ctrl + J` → **Enter** al Comando Bonus (~1.2 s: BD limpia + `14 [PASS]`).
> **DI:** *"Como **bonus**, este comando reconstruye la base desde cero con `tecnostock_inventario.sql` y corre `tests/run_tests.php`: **14 de 14 pruebas aprobadas** —flujos normales, errores y límites."*

**4:03 – 4:15 | EN PANTALLA:** **P2 (GitHub)** mostrando commits, `sql/` y `docs/CASOS_DE_PRUEBA.md`.
> **DI:** *"Todo el código, SQL, guía y pruebas quedan en GitHub con commits ordenados. Así TecnoStock tiene un inventario seguro y trazable. Muchas gracias."*
