# Guion Teleprompter (Segunda Pantalla) · TecnoStock · 4:45 min

> **Meta:** 100 / 100 (Nota 7,0). **Nunca pases de `4:50`** (el profe corta a los `5:00`).
> Cada bloque separa **EN PANTALLA / QUÉ HACER** y **QUÉ DECIR EN VOZ ALTA**.

---

## CHECKLIST ANTES DE APRETAR REC (1 minuto)
1. **Doble clic en** `c:\Users\nueva\Desktop\sist info\ABRIR_VSCODE_PARA_VIDEO.bat` → abre VS Code con los 4 archivos en orden.
   - Dentro de VS Code: `Ctrl + +` dos veces (letra grande), `Ctrl + B` (esconder barra lateral), abre Terminal (`Terminal → New Terminal`), pega y **deja listo sin apretar Enter todavía** (o ya copiado en el portapapeles) el **Comando Bonus**:
     ```powershell
     cls; Get-Content -Raw -Encoding UTF8 sql\tecnostock_inventario.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4; C:\xampp\php\php.exe tests\run_tests.php
     ```
   - Esconde la terminal con `Ctrl + J` (la abrirás en el minuto `4:10`).
2. **Abre Chrome/Edge en MODO INCÓGNITO (`Ctrl + Shift + N`)** con zoom `125%` y estas **4 pestañas en orden**:
   - **Pestaña 1:** `http://localhost/tecnostock-inventario/video/planilla_caotica_tecnostock.html`
   - **Pestaña 2:** `https://github.com/vixh0p/tecnostock-inventario` (scrolleado en la sección **1. Análisis y Requerimientos / Matriz de Trazabilidad**)
   - **Pestaña 3:** `http://localhost/phpmyadmin` (BD `tecnostock_inventario` → pestaña Estructura o Diseñador)
   - **Pestaña 4:** `http://localhost/tecnostock-inventario/login.php`
3. **Asegura que Apache y MySQL estén corriendo** (si los iniciaste en XAMPP Control Panel, ambos en verde).

---

## BLOQUE 1 · Gancho + Problema, Actor, Alcance y Trazabilidad (`0:00 – 0:45`)

**0:00 – 0:10 | EN PANTALLA:** Estás en **Pestaña 1** (`planilla_caotica_tecnostock.html`). Mueve el mouse brevemente sobre `DUPLICADO` y `-3 STOCK NEGATIVO`.
> **DI:** *"¿Qué pasa cuando un emprendimiento tecnológico lleva su inventario en una planilla? Esto: códigos duplicados, stock negativo y cero claridad de lo que realmente hay en bodega."*

**0:10 – 0:45 | EN PANTALLA:** Cambias a **Pestaña 2** (GitHub `README.md`, mostrando las tablas de Requerimientos Funcionales y Matriz de Trazabilidad).
> **DI:** *"Hola, soy **[Tu Nombre]**, y para resolver esto construí **TecnoStock**. El **problema** era reemplazar las planillas propensas a errores; el **actor principal** es el **encargado de inventario**, un usuario no técnico; y el **alcance** abarca administrar productos, categorías y movimientos de entradas y salidas en servidor local **XAMPP**, sin frameworks complejos, con **HTML5, Bootstrap 5, JavaScript, PHP 8 con PDO y MySQL**. Como muestra esta **matriz de trazabilidad** en el repositorio, cada requerimiento (`RF-01` a `RF-09`) y cada regla de negocio (`RN-01` a `RN-06`) se conecta explícitamente con su módulo PHP, su restricción SQL y su caso de prueba."*

---

## BLOQUE 2 · Base de Datos Relacional e Integridad (`0:45 – 1:15`)

**0:45 – 1:15 | EN PANTALLA:** Cambias a **Pestaña 3** (`phpMyAdmin`, mostrando las 4 tablas de `tecnostock_inventario` y su estructura/relaciones).
> **DI:** *"En **MySQL** modelé cuatro tablas normalizadas en InnoDB: `usuarios`, `categorias`, `productos` y `movimientos`, relacionadas con claves primarias y foráneas. Desde la raíz garantizamos integridad: el `codigo` del producto tiene restricción `UNIQUE` contra duplicados, precio y existencias tienen restricciones `CHECK` no negativas, y las llaves foráneas usan `ON DELETE RESTRICT` para impedir eliminar físicamente productos con historial. Todo viene respaldado en el script reproducible `sql/tecnostock_inventario.sql`."*

---

## BLOQUE 3 · Demo Completa E2E + Pruebas de Fuego (`1:15 – 2:55`)

**1:15 – 1:30 | EN PANTALLA:** Cambias a **Pestaña 4** (`login.php` en Incógnito). Clic en **"Rellenar"** → clic en **"Ingresar al centro de control"**.
> **DI:** *"Ahora veamos el flujo completo de extremo a extremo. Iniciamos sesión con un usuario registrado; las contraseñas se verifican con `bcrypt` y sesiones seguras de PHP."*

**1:30 – 1:50 | EN PANTALLA:** En **`index.php` (Centro de Control)** muestras 5 segundos el Hero Cyber-Neon, la Salud del catálogo (`71%`), los 4 KPIs y las barras por categoría. Luego clic en **"Productos"** → escribes `AUD` en el buscador → limpias → clic en botón rojo **"Solo Stock Crítico (2)"** → clic de nuevo para ver todos.
> **DI:** *"Personalicé la interfaz con un estilo **Cyber-Neon** sobre Bootstrap 5 para hacerla moderna, responsiva y fácil de leer: muestra la salud del catálogo, alertas críticas y existencias por categoría. En **Productos** podemos buscar por nombre, código o categoría y filtrar en un clic los productos con **stock crítico**."*

**1:50 – 2:15 | EN PANTALLA:** Clic en **"Nuevo producto"**.
- **Prueba de Fuego #1:** Escribe Código `TEC-001`, Nombre `Teclado Mecánico HyperClick`, Categoría `Periféricos`, Precio **`-5000`** → clic en **"Registrar producto"** (¡salta error rojo de JS al instante!).
- Corrige Precio a **`49990`**, Stock actual **`10`**, Stock mínimo **`5`** → clic en **"Registrar producto"**.
- En la tabla, clic en el botón azul **Editar (lápiz)** de `TEC-001` → cambia Precio a **`45990`** → clic en **"Guardar cambios"**.
> **DI:** *"Primera **prueba de fuego**: registro el **Teclado Mecánico HyperClick (`TEC-001`)** intentando poner un precio negativo `-5000`, y JavaScript me frena de inmediato. Corrijo a `49990`, stock `10` y mínimo `5`, y lo guardo. También podemos **editar** precio, categoría o descripción; y si alguien cambia el stock desde edición, el sistema registra automáticamente un movimiento de ajuste para no romper la trazabilidad."*

**2:15 – 2:40 | EN PANTALLA:** Clic en **"Movimientos"** en la barra superior.
- Selecciona `TEC-001`, Tipo **Entrada (+)**, Cantidad **`2`**, Obs `Reposicion prueba` → **"Confirmar movimiento"** (sube `10 → 12`).
- **Prueba de Fuego #2:** Selecciona `TEC-001`, Tipo **Salida (-)**, Cantidad **`50`** → **"Confirmar movimiento"** (¡el servidor PHP rechaza la operación!).
- Cambia Cantidad a **`9`**, Obs `Venta grande demo` → **"Confirmar movimiento"** (baja `12 → 3`, salta el **Toast rojo de Alerta de Stock Bajo**!).
> **DI:** *"Ahora **Movimientos**. Primero registro una **entrada** de `2` unidades: el stock sube automáticamente de `10` a `12`. Segunda **prueba de fuego**: intento registrar una **salida de `50`** y el servidor PHP la rechaza porque **ninguna salida puede dejar el stock bajo cero**. Ahora hago una **salida** válida de `9`: el stock baja automáticamente a `3`, salta la notificación y se activa la **alerta visual de stock bajo** al quedar bajo el mínimo de `5`, guardando fecha, tipo, cantidad y usuario responsable."*

**2:40 – 2:55 | EN PANTALLA:** Clic en **"Productos"** → en la fila roja de `TEC-001`, clic en el ícono de **reloj (Kardex)** para mostrar el historial (`0→10`, `10→12`, `12→3`) → cierra el modal → clic en botón rojo **Desactivar** → acepta confirmación.
> **DI:** *"Podemos revisar su **Kardex** en vivo sin salir del catálogo. Y si el producto se descontinúa, lo **desactivamos mediante POST con token CSRF**: nunca se elimina físicamente porque ya tiene movimientos históricos."*

---

## BLOQUE 4 · Recorrido por el Código y Reglas de Negocio (`2:55 – 4:10`)

**2:55 – 3:12 | EN PANTALLA:** Cambias a **VS Code** → Pestaña 1: **`productos.php`**. Señala líneas **`137–143`** (`estado_stock_info()`, `$esBajo = ... stock_actual < stock_minimo` y `<tr class="<?= $rowClass ?>">`) y luego baja un segundo a líneas **`197–201`** (`<form method="post" action="producto_estado.php">` + `<?= csrf_field() ?>`).
> **DI:** *"Veamos cómo respaldamos estas reglas en el código. En `productos.php`, dentro del `foreach` de la tabla Bootstrap (líneas 137 a 143), evaluamos `stock_actual < stock_minimo` con `estado_stock_info()` para aplicar `ts-row-low-stock` y mostrar el badge de stock bajo, escapando todo con `e()` contra XSS. Y abajo, en las líneas 197 a 201, la desactivación se envía por `POST` con `csrf_field()`, nunca por `GET`."*

**3:12 – 3:30 | EN PANTALLA:** Pestaña 2: **`public/js/validaciones.js`**. Dentro de `inicializarFormularioProducto()`, señala líneas **`154–173`** (`valPrecio < 0`, `valStock < 0`, `valMin < 0`) y **`182–188`** (`e.preventDefault()`). Luego baja a `inicializarFormularioMovimiento()`, líneas **`226–237`** (`actualizarPreview()`).
> **DI:** *"En `validaciones.js`, la función `inicializarFormularioProducto()` valida precio y stocks en las líneas 154 a 173: si algún valor es negativo, `e.preventDefault()` frena el envío al instante y marca el error en Bootstrap. Más abajo, `actualizarPreview()` (líneas 226 a 237) calcula en vivo `stockActual - cant` para avisar antes de enviar si el stock quedará negativo o bajo el mínimo."*

**3:30 – 3:44 | EN PANTALLA:** Pestaña 3: **`config/db.php`**. Señala la función `get_pdo()` (líneas **`18–45`**): `static $pdo`, `$options` (`ERRMODE_EXCEPTION` y `EMULATE_PREPARES => false`) y el bloque `try/catch (PDOException $e)`.
> **DI:** *"En `config/db.php`, la función `get_pdo()` centraliza la conexión a MySQL reutilizando una sola instancia `PDO`. Configuramos `ERRMODE_EXCEPTION` y `EMULATE_PREPARES => false` para forzar consultas preparadas nativas contra inyección SQL, y el `try/catch` captura fallos sin exponer credenciales."*

**3:44 – 4:10 | EN PANTALLA:** Pestaña 4: **`app/inventory_service.php`**. Señala primero `cambiar_estado_producto()` en líneas **`389–404`** (`UPDATE productos SET estado = :estado`). Luego baja a `registrar_movimiento()`: señala `filter_var` (**línea `440`**), `$pdo->beginTransaction()` + `SELECT ... FOR UPDATE` (**líneas `455–462`**), bloqueo de salida bajo cero con `rollBack()` (**líneas `482–490`**), e `INSERT INTO movimientos` + `UPDATE productos` (**líneas `496–515`**).
> **DI:** *"Finalmente, en `inventory_service.php` viven las reglas críticas en servidor. Primero, `cambiar_estado_producto()` (líneas 389 a 404) hace un `UPDATE` de borrado lógico en vez de `DELETE`. Luego, la función clave `registrar_movimiento()`: revalida la cantidad con `filter_var` (línea 440), inicia una **transacción PDO** con `beginTransaction()` y bloquea la fila con `SELECT ... FOR UPDATE` (líneas 455 a 462). Si la salida supera el stock real (línea 482), ejecuta `rollBack()` y la rechaza. Si es válida (líneas 496 a 515), inserta el movimiento con `NOW()` y el `id_usuario` de sesión y actualiza `stock_actual` de forma atómica con `commit()`."*

---

## BLOQUE 5 · BONUS EN VIVO (Reconstrucción SQL + 14 Pruebas QA) + GitHub y Cierre (`4:10 – 4:45`)

**4:10 – 4:30 | EN PANTALLA:** Dentro de **VS Code**, aprietas **`Ctrl + J`** para mostrar la terminal y **ejecutas el Comando Bonus** (tarda solo ~1.2 segundos!):
```powershell
cls; Get-Content -Raw -Encoding UTF8 sql\tecnostock_inventario.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4; C:\xampp\php\php.exe tests\run_tests.php
```
*(Se reconstruye la BD desde cero en vivo y aparecen las **14 pruebas `[PASS]`** al instante).*
> **DI:** *"Y como **bonus final**, en un solo comando demostramos dos cosas en vivo: reconstruimos toda la base de datos desde cero ejecutando `tecnostock_inventario.sql` —probando que es 100% reproducible— y corremos nuestra suite automatizada `tests/run_tests.php`: **14 de 14 pruebas aprobadas**, validando login, duplicados, negativos, salidas sobre stock, stock exacto en cero y bloqueo de `DELETE` físico."*

**4:30 – 4:45 | EN PANTALLA:** Cambias 10 segundos a **Pestaña 2 (GitHub)** mostrando la lista de commits, la carpeta `sql/` y `docs/CASOS_DE_PRUEBA.md`.
> **DI:** *"Todo el código, la guía de instalación, el script SQL y los casos de prueba están respaldados en GitHub con un historial ordenado de commits. Así **TecnoStock** dejó atrás las planillas y ahora tiene un inventario seguro, trazable y moderno. Muchas gracias."*
