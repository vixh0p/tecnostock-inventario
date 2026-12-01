# Guion de Video Explicativo · TecnoStock (Duracion objetivo: 4:45 min)

> **Regla de la rubrica:** Solo se evalua de `0:00` a `5:00`. Este guion esta medido para **4:45 minutos** (~680 palabras), dandote 15 segundos de margen seguro.

## Preparacion rapida antes de grabar (deja estas 5 pestanas abiertas en orden)
1. **Pestana 1:** `http://localhost/tecnostock-inventario/video/planilla_caotica_tecnostock.html` (la planilla caotica para los primeros 5 segundos)
2. **Pestana 2:** `http://localhost/phpmyadmin` en la BD `tecnostock_inventario` (pestana Estructura / Diseñador)
3. **Pestana 3:** `http://localhost/tecnostock-inventario/login.php` (credenciales: `encargado@tecnostock.cl` / `Tecno2026*`)
4. **VS Code (zoom 130%)** con 4 archivos ya abiertos:
   - `productos.php` (HTML5 + Bootstrap + alerta stock bajo)
   - `public/js/validaciones.js` (validacion inmediata cliente)
   - `config/db.php` (conexion PDO + excepciones)
   - `app/inventory_service.php` (consultas preparadas, transaccion PDO `FOR UPDATE` y borrado logico)
5. **Pestana 4:** Tu repositorio en GitHub (`https://github.com/vixh0p/tecnostock-inventario`)

---

## Bloque 1 · Gancho, problema y solucion (`0:00 – 0:35`)
**[Pantalla: Pestana 1 — `planilla_caotica_tecnostock.html` durante 5 segundos -> cambias a `login.php`]**

"¿Alguna vez intentaron llevar un negocio de tecnologia en una planilla? Pasa exactamente esto: codigos duplicados, precios o stock en negativo y cero claridad de cuanto queda realmente en bodega.

Hola, soy **[Tu Nombre]**, y para rescatar a **TecnoStock** de este caos construi esta aplicacion web de inventario. Esta pensada para el **encargado de inventario**, un usuario no tecnico, y fue desarrollada sin frameworks complejos usando **XAMPP, HTML5 con Bootstrap 5, JavaScript, PHP 8 con PDO y MySQL**."

---

## Bloque 2 · Base de datos relacional e integridad (`0:35 – 1:15`)
**[Pantalla: Pestana 2 — phpMyAdmin mostrando `tecnostock_inventario` + vista rapida de `sql/tecnostock_inventario.sql`]**

"Primero veamos la base de datos relacional en **MySQL**. Modele cuatro tablas conectadas con claves primarias y foraneas en InnoDB: `usuarios`, `categorias`, `productos` y `movimientos`.

Para garantizar la integridad desde la base de datos, el campo `codigo` tiene restriccion `UNIQUE` para impedir duplicados, los precios y existencias tienen restricciones `CHECK` no negativas, y las llaves foraneas usan `ON DELETE RESTRICT` para que nunca se borre fisicamente un producto con historial. Todo viene en el script `sql/tecnostock_inventario.sql`, 100% reproducible."

---

## Bloque 3 · Demo en vivo: "Un dia en TecnoStock" + Prueba de Fuego (`1:15 – 2:45`)
**[Pantalla: Pestana 3 — `login.php` -> inicias sesion con `encargado@tecnostock.cl` / `Tecno2026*`]**

"Ahora probemos el sistema en vivo. Iniciamos sesion con un usuario registrado; el acceso usa contrasenas hasheadas con bcrypt y sesiones seguras de PHP.

**[En `index.php` y luego `productos.php` -> muestras buscador, filtro "Solo Stock Critico (2)" y el boton de modo oscuro/claro]**

Al entrar vemos el panel con indicadores en tiempo real y los productos criticos listos para reponer. En el catalogo, priorice una interfaz clara con Bootstrap, alertas por color, buscador por **nombre, codigo o categoria** y un boton rapido de **Solo Stock Critico**.

**[Clic en "Nuevo producto" -> PRUEBA DE FUEGO #1: ingresas codigo `TEC-001`, nombre `Teclado Mecanico HyperClick`, categoria `Perifericos`, precio `-5000` -> salta alerta JS! Corriges precio a `49990`, stock actual `10`, stock minimo `5` -> Guardas]**

Hagamos la primera **prueba de fuego**: al crear el **Teclado Mecanico HyperClick (`TEC-001`)**, intento ingresar un precio negativo de `-5000`. JavaScript me frena al instante. Corrijo el precio a `49990`, dejo stock `10` y minimo `5`, y lo guardo. Desde aqui tambien podemos **editar** precio, descripcion, categoria o cantidades cuando queramos.

**[Vas a `Movimientos` -> seleccionas `TEC-001`, tipo `Salida`, cantidad `50` -> Confirmar -> PRUEBA DE FUEGO #2: el servidor PHP rechaza la salida! Luego registras `Salida` de `7` unidades -> Confirmar -> aparece Toast + alerta de stock bajo (`10 -> 3`)]**

Ahora vamos a **Movimientos**. Segunda prueba de fuego: tenemos `10` teclados e intento registrar una **salida de `50`**. El servidor PHP rechaza la operacion porque ninguna salida puede dejar el stock bajo cero. Ahora registramos una venta real de `7` unidades: el stock se actualiza **automaticamente de `10` a `3`**, aparece la notificacion en vivo y, como quedo bajo el minimo de `5`, se enciende la **alerta roja de stock bajo**, guardando fecha, tipo, cantidad y usuario responsable.

**[Vuelves a `Productos` -> clic en icono reloj (Kardex) de `TEC-001` para mostrar el historial -> luego clic en boton rojo "Desactivar" -> cambia a inactivo]**

Ademas podemos revisar el **Kardex** de cualquier producto sin salir de la tabla. Y si este producto deja de venderse, lo **desactivamos**: nunca se elimina fisicamente porque ya tiene movimientos registrados."

---

## Bloque 4 · Recorrido por el codigo vinculado a reglas de negocio (`2:45 – 4:15`)
**[Pantalla: VS Code con las 4 pestanas ya listas]**

"Veamos rapidamente como se implementa cada regla en el codigo:

1. **`productos.php` (HTML5 + Bootstrap):** Usamos tablas responsivas y evaluamos `stock_actual < stock_minimo` para resaltar la fila y renderizar el badge de stock bajo.
2. **`public/js/validaciones.js` (JavaScript):** Validamos formularios antes del envio para bloquear negativos y calcular en vivo el stock estimado en movimientos.
3. **`config/db.php` (PHP 8 + PDO + MySQL):** Configuramos PDO con consultas preparadas nativas (`EMULATE_PREPARES => false`) y manejo de excepciones `try/catch`.
4. **`app/inventory_service.php` (Reglas en servidor):** Repetimos todas las validaciones en PHP, usamos consultas preparadas (`prepare` y `execute`) contra inyeccion SQL, y en `registrar_movimiento()` envolvemos todo en una **transaccion PDO con `FOR UPDATE`**: validamos que la salida no supere el stock, insertamos el movimiento con el usuario de la sesion y actualizamos `stock_actual` de forma atomica. Y en `cambiar_estado_producto()` ejecutamos un `UPDATE` de borrado logico en vez de `DELETE`."

---

## Bloque 5 · Pruebas, GitHub y cierre (`4:15 – 4:45`)
**[Pantalla: Pestana 4 — GitHub mostrando estructura, commits y `docs/CASOS_DE_PRUEBA.md`]**

"Por ultimo, en nuestro repositorio de **GitHub** esta todo el codigo organizado con historial de commits limpio, el script SQL reproducible y una suite automatizada (`tests/run_tests.php`) que verifica 14 casos de prueba: flujos normales, errores y limites.

Asi **TecnoStock** paso del caos de la planilla a un inventario seguro, trazable y listo para operar. Muchas gracias."
