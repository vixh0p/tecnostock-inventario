# Guion de Video 100/100 · TecnoStock (Duracion exacta: 4:40 min)

> **Regla critica de la rubrica:** El docente corta la evaluacion exactamente a los **`5:00`**.
> Este guion esta calibrado en **4:40 minutos** (~660 palabras) y demuestra **todo el flujo MVP antes del minuto 3:00**, cubriendo explicitamente todos los puntos donde suelen descontar puntaje.

---

## Preparacion obligatoria antes de apretar REC
1. **Abre el navegador en modo INCOGNITO (`Ctrl + Shift + N`)** -> evita que aparezca el desplegable de autocompletado con cuentas personales guardadas en el login.
2. **Zoom al 125%–130%** en navegador y VS Code para que tablas y codigo se lean perfecto.
3. **Deja estas 5 pestanas abiertas en orden:**
   - **Pestana 1:** `http://localhost/tecnostock-inventario/video/planilla_caotica_tecnostock.html`
   - **Pestana 2:** `http://localhost/phpmyadmin` en la BD `tecnostock_inventario` (Estructura / Disenador)
   - **Pestana 3:** `http://localhost/tecnostock-inventario/login.php`
   - **Pestana 4:** `https://github.com/vixh0p/tecnostock-inventario` (ubicado en la tabla de **Matriz de Trazabilidad** del `README.md`)
   - **VS Code** con 4 archivos ya abiertos:
     1. `productos.php` (HTML5 + Bootstrap + alerta stock bajo)
     2. `public/js/validaciones.js` (validaciones inmediatas en cliente)
     3. `config/db.php` (conexion PDO segura)
     4. `app/inventory_service.php` (consultas preparadas, transaccion PDO `FOR UPDATE`, ajuste auditable y borrado logico)
4. **Terminal lista** (opcional, 5 seg al final) con el resultado visible de:
   `C:\xampp\php\php.exe tests\run_tests.php` -> `14 aprobadas, 0 fallidas`.

---

## Bloque 1 · Gancho, Problema, Actor, Alcance y Trazabilidad (`0:00 – 0:45`)
> *[Pantalla: 5 seg en **Pestana 1 (`planilla_caotica_tecnostock.html`)** -> 15 seg en **Pestana 4 (`README.md` mostrando la tabla de Requerimientos y Matriz de Trazabilidad)**]*

"¿Que pasa cuando un negocio tecnologico lleva su inventario en una planilla? Esto: codigos duplicados, stock en negativo y cero control real.

Hola, soy **[Tu Nombre]**, y esta es mi solucion web para **TecnoStock**.
- **Problema:** centralizar el catalogo de accesorios tecnologicos eliminando errores manuales.
- **Actor principal:** el **encargado de inventario**, un usuario no tecnico.
- **Alcance:** administrar productos, categorias y movimientos de entradas y salidas en servidor local **XAMPP**, sin frameworks complejos, usando **HTML5, Bootstrap 5, JavaScript, PHP 8 con PDO y MySQL**.

Como ven aqui en el `README` del repositorio, existe **trazabilidad explicita**: cada requerimiento funcional (`RF-01` al `RF-09`) y cada regla de negocio (`RN-01` a `RN-06`) esta conectada directamente con su archivo PHP, su restriccion en MySQL y su caso de prueba."

---

## Bloque 2 · Base de Datos Relacional e Integridad (`0:45 – 1:15`)
> *[Pantalla: **Pestana 2 (`phpMyAdmin`)** mostrando las 4 tablas de `tecnostock_inventario` y relaciones]*

"En **MySQL** modele cuatro tablas normalizadas en InnoDB: `usuarios`, `categorias`, `productos` y `movimientos`, conectadas con claves primarias y foraneas.

Desde la propia base garantizamos la integridad: `codigo` tiene restriccion `UNIQUE` contra duplicados, precio y existencias tienen restricciones `CHECK` no negativas, y las llaves foraneas usan `ON DELETE RESTRICT` para impedir borrar fisicamente productos con historial. Ademas, incluimos el script reproducible `sql/tecnostock_inventario.sql` y la guia de instalacion en el repositorio."

---

## Bloque 3 · Demo Completa E2E + Pruebas de Fuego (`1:15 – 2:55`)
> *[Pantalla: **Pestana 3 (`login.php` en Incognito)** -> clic en boton **"Rellenar"** -> **"Ingresar al centro de control"**]*

"Veamos el flujo completo de extremo a extremo. Iniciamos sesion con un usuario registrado; las claves se verifican con `bcrypt` y sesiones seguras.

> *[En **`index.php`** (Centro de Control Cyber-Neon): muestras 5 seg el Hero, la Salud del catalogo (71%), KPIs y barras por categoria -> pasas a **`productos.php`** -> pruebas buscador y boton **"Solo Stock Critico (2)"**]*

Personalice la interfaz con un estilo **Cyber-Neon** sobre Bootstrap 5 para que sea clara, moderna y facil de leer: muestra salud del catalogo, alertas criticas y existencias por categoria. En **Productos** podemos buscar por nombre, codigo o categoria y filtrar de un clic los productos en **stock critico**.

> *[Clic en **"Nuevo producto"** -> **PRUEBA DE FUEGO #1:** codigo `TEC-001`, nombre `Teclado Mecanico HyperClick`, categoria `Perifericos`, precio `-5000` -> salta alerta JS! Corriges a `49990`, stock `10`, minimo `5` -> Guardas -> luego abres **Editar** y cambias el precio a `45990` y guardas]*

Hacemos la primera **prueba de fuego**: al crear el **Teclado Mecanico HyperClick (`TEC-001`)**, intento poner precio `-5000` y JavaScript me frena de inmediato. Corrijo a `49990`, stock `10` y minimo `5`, y lo registro. Tambien podemos **editar** precio, categoria o descripcion; y si alguien ajusta el stock desde edicion, el sistema registra automaticamente un movimiento de ajuste para no perder trazabilidad.

> *[Vas a **`movimientos.php`** -> eliges `TEC-001`, tipo **Entrada**, cantidad `2` -> Confirmar (`10 -> 12`). Luego **PRUEBA DE FUEGO #2:** eliges `TEC-001`, **Salida**, cantidad `50` -> Confirmar -> **el servidor PHP bloquea la operacion**! Luego **Salida** de `9` -> Confirmar (`12 -> 3`) -> aparece Toast y alerta roja de **Stock Bajo**]*

Ahora probamos **Movimientos**. Primero registramos una **entrada** de `2` unidades: el stock sube automaticamente de `10` a `12`. Segunda prueba de fuego: intento sacar `50` unidades y el servidor PHP lo bloquea porque **ninguna salida puede dejar el stock bajo cero**. Ahora registro una **salida** valida de `9`: el stock baja automaticamente a `3`, salta la notificacion y se activa la **alerta visual de stock bajo** al quedar bajo el minimo de `5`, guardando fecha, tipo, cantidad y usuario responsable.

> *[Vuelves a **`productos.php`** -> clic en icono reloj (Kardex) de `TEC-001` -> cierras modal -> clic en boton rojo **Desactivar** -> cambia a inactivo]*

Podemos auditar su **Kardex** en vivo. Y si deja de venderse, lo **desactivamos mediante POST protegido con token CSRF**, conservando intacto todo su historial sin eliminarlo fisicamente."

---

## Bloque 4 · Recorrido por el Codigo y Reglas de Negocio (`2:55 – 4:15`)
> *[Pantalla: **VS Code** pasando por las 4 pestanas abiertas]*

"Veamos como respaldamos cada regla en el codigo:
1. **`productos.php` (HTML5 + Bootstrap):** Renderiza el catalogo responsivo y evalua `stock_actual < stock_minimo` para resaltar la fila y mostrar la alerta de stock bajo.
2. **`public/js/validaciones.js` (JavaScript):** Valida formularios al instante bloqueando negativos y muestra en vivo el stock estimado en movimientos.
3. **`config/db.php` (PDO + MySQL):** Usa PDO con `ERRMODE_EXCEPTION` y `EMULATE_PREPARES => false` para consultas preparadas nativas.
4. **`app/inventory_service.php` (PHP 8 + PDO):** Repetimos todas las validaciones en servidor, protegemos mutaciones con **POST + token CSRF**, y en `registrar_movimiento()` ejecutamos una **transaccion PDO con bloqueo `FOR UPDATE`**: verificamos stock disponible, insertamos el movimiento con el `id_usuario` de la sesion y actualizamos `stock_actual` de forma atomica. En `actualizar_producto()` auditamos cualquier cambio de stock como movimiento, y en `cambiar_estado_producto()` hacemos borrado logico con `UPDATE`."

---

## Bloque 5 · Pruebas QA, GitHub y Cierre (`4:15 – 4:40`)
> *[Pantalla: 8 seg en **terminal con `tests/run_tests.php` (`14 aprobadas, 0 fallidas`)** -> 10 seg en **Pestana 4 (GitHub)** mostrando commits, `sql/` y `docs/CASOS_DE_PRUEBA.md`]*

"Para asegurar calidad implemente una suite automatizada en `tests/run_tests.php` que valida **14 casos de prueba** —flujos normales, errores y limites como stock exacto en cero y bloqueo de `DELETE` fisico—, documentada junto al script SQL, la guia de instalacion y un historial ordenado de commits en GitHub.

Con esto, **TecnoStock** paso del caos de la planilla a un sistema seguro, trazable y listo para operar. Muchas gracias."
