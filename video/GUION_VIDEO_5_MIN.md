# Guion Teleprompter Ultra Claro · TecnoStock · 4:20 min

> **Meta:** 100 / 100 (Nota 7,0). Solo **~290 palabras** para hablar tranquilo (~4:20 min con clics y escritura, 40 seg de margen bajo `5:00`).

---

## PRE-GRABACIÓN (1 minuto)
1. **XAMPP:** Apache y MySQL en verde. Antes de grabar, corre 1 vez el Comando Bonus para dejar la BD limpia con los 8 productos base y `TEC-001` libre.
2. **VS Code:** Doble clic en `ABRIR_VSCODE_PARA_VIDEO.bat`. `Ctrl++` x2, `Ctrl+B`, pega el **Comando Bonus** en Terminal y oculta con `Ctrl+J`:
   ```powershell
   cls; Get-Content -Raw -Encoding UTF8 sql\tecnostock_inventario.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4; C:\xampp\php\php.exe tests\run_tests.php
   ```
3. **Incógnito (`Ctrl+Shift+N`) · Zoom 125% · 4 pestañas en orden:**
   - **P1:** `http://localhost/tecnostock-inventario/video/planilla_caotica_tecnostock.html`
   - **P2:** `https://github.com/vixh0p/tecnostock-inventario` *(ya scrolleado en Matriz de Trazabilidad)*
   - **P3:** `http://localhost/phpmyadmin` *(YA abierta la BD **`tecnostock_inventario`** — NO `tecnostock`)*
   - **P4:** `http://localhost/tecnostock-inventario/login.php`
4. **Regla de oro del reloj:** No leas todo el README, ni abras tabla por tabla en phpMyAdmin, ni scrollees todo el panel; así llegas a VS Code en `2:45` sobrado.

---

## BLOQUE 1 · Gancho + Contexto y Trazabilidad (`0:00 – 0:30`)

**0:00 – 0:10 | P1 (`planilla_caotica_tecnostock.html`):** señala `DUPLICADO` y `-3 STOCK NEGATIVO`.
> **DI:** *"Buenas noches profesor, soy Vicente Figueroa. Esto pasa al llevar inventario en planillas: códigos duplicados, stock negativo y cero control."*

**0:10 – 0:30 | P2 (GitHub `README.md` — en Matriz de Trazabilidad, SIN leer todo):**
> **DI:** *"Por eso creé TecnoStock para el encargado de inventario, en XAMPP con HTML5, Bootstrap, JS, PHP 8 con PDO y MySQL. Aquí está la matriz que conecta cada requerimiento y regla con su código y prueba."*

---

## BLOQUE 2 · Base de Datos (`0:30 – 0:50`) · ⏰ Meta: estar en Login a `0:50`

**0:30 – 0:50 | P3 (`phpMyAdmin` — ⚠️ SOLO `tecnostock_inventario`, vista general de las 4 tablas SIN abrir una por una):**
> **DI:** *"En MySQL, en la base `tecnostock_inventario`, tengo cuatro tablas InnoDB con claves primarias y foráneas: código único, restricciones `CHECK` no negativas y `ON DELETE RESTRICT` para no borrar productos con historial."*

---

## BLOQUE 3 · Demo Completa E2E (`0:50 – 2:45`) · ⏰ Meta: pasar a VS Code en `2:45`

**0:50 – 1:00 | P4 (`login.php`):** clic en **Rellenar** → **Ingresar al centro de control**.
> **DI:** *"Iniciamos sesión con clave `bcrypt` y sesiones seguras."*

**1:00 – 1:12 | `index.php` (solo 5 seg, SIN scrollear todo) → clic en Productos:**
> **DI:** *"En el panel vemos salud del catálogo, alertas críticas y existencias por categoría."*

**1:12 – 1:25 | `productos.php`:** busca `AUD` → **Filtrar** → limpia → clic **"Solo Stock Crítico"** → clic de nuevo.
> **DI:** *"Aquí buscamos por nombre, código o categoría y filtramos stock crítico en un clic."*

**1:25 – 1:55 | + Nuevo producto + Editar:**
- `CAR-410`, `Teclado Demo`, `Periféricos`, precio `-500` → **Registrar** *(JS frena negativo)*
- Cambias precio a `25000`, stock `10`, mín `5` → **Registrar** *(PHP frena duplicado `CAR-410`)*
- Cambias código a `TEC-001` → **Registrar** *(creado)* → clic lápiz **Editar** de `TEC-001` → precio `20000` → **Guardar**.
> **DI:** *"Al crear probamos las reglas: si pongo precio negativo, JavaScript me frena; si repito el código `CAR-410`, el servidor PHP lo rechaza. Cambio a `TEC-001`, stock 10 y mínimo 5, y lo guardo. También podemos editarlo y si cambia el stock se registra un ajuste automático."*

**1:55 – 2:30 | Movimientos:**
- `TEC-001`, **Entrada** `2` → **Confirmar** (`10→12`)
- **Salida** `50` → **Confirmar** *(PHP rechaza bajo cero)*
- **Salida** `9` → **Confirmar** (`12→3`, salta **Toast rojo de Stock Bajo**).
> **DI:** *"En Movimientos hago una entrada de 2 y el stock sube solo a 12. Si intento sacar 50, PHP lo bloquea para no quedar bajo cero. Saco 9: baja a 3, salta la alerta de stock bajo y queda guardado con fecha y usuario."*

**2:30 – 2:45 | Productos → Desactivar:** botón rojo **Desactivar** en `TEC-001` → Aceptar.
> **DI:** *"Y si ya no se vende, lo desactivamos por POST con token CSRF, conservando su historial sin borrarlo físicamente."*

---

## BLOQUE 4 · Código en VS Code (`2:45 – 3:55`) · 1 frase clara por pestaña

**2:45 – 2:58 | P1 `productos.php`** *(líneas `137–143` y `197–201`)*:
> **DI:** *"En `productos.php` evaluamos `stock_actual < stock_minimo` para marcar la alerta roja y usamos `POST` con `csrf_field()` para desactivar."*

**2:58 – 3:10 | P2 `public/js/validaciones.js`** *(líneas `154–188` y `226`)*:
> **DI:** *"En `validaciones.js` bloqueamos negativos en el cliente con `e.preventDefault()` y calculamos el stock estimado en vivo."*

**3:10 – 3:22 | P3 `config/db.php`** *(líneas `18–45`)*:
> **DI:** *"En `config/db.php`, `get_pdo()` conecta con `ERRMODE_EXCEPTION`, `EMULATE_PREPARES => false` para consultas preparadas nativas, y `try/catch`."*

**3:22 – 3:55 | P4 `app/inventory_service.php`** *(línea `389` y luego baja a `455–515`)*:
> **DI:** *"En `inventory_service.php`, `cambiar_estado_producto()` hace `UPDATE` lógico en vez de `DELETE`. Y `registrar_movimiento()` abre una transacción PDO con `FOR UPDATE`, hace `rollBack()` si la salida supera el stock y actualiza con `commit()` de forma atómica."*

---

## BLOQUE 5 · Bonus en Vivo + GitHub (`3:55 – 4:20`)

**3:55 – 4:10 | Terminal VS Code (`Ctrl + J` → Enter al Comando Bonus):**
> **DI:** *"Como bonus, este comando reconstruye la base desde cero con nuestro script SQL y corre las 14 pruebas automatizadas: 14 de 14 aprobadas."*

**4:10 – 4:20 | P2 (GitHub):** archivos y commits en `main`.
> **DI:** *"Todo el código, SQL y pruebas quedan ordenados en GitHub. Muchas gracias profesor."*
