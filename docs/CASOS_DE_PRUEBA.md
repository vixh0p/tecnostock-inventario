# Matriz de Casos de Prueba · TecnoStock

Evidencia de pruebas sobre flujos normales, entradas inválidas y casos límite. Todos los casos pueden re-ejecutarse automáticamente con:

```powershell
C:\xampp\php\php.exe tests\run_tests.php
```

| ID | Tipo | Caso de prueba | Regla / RF | Datos de entrada | Resultado esperado | Estado |
|---|---|---|---|---|---|---|
| **CP-01** | Normal | Inicio de sesión válido | RF-01 | `encargado@tecnostock.cl` / `Tecno2026*` | Autentica vía `password_verify` e inicia sesión | Verificado |
| **CP-02** | Error | Inicio de sesión con clave errónea | RF-01 | `encargado@tecnostock.cl` / `ClaveErronea123` | Rechaza acceso sin revelar qué dato falló | Verificado |
| **CP-03** | Normal | Registro de producto nuevo con stock inicial | RF-02 | `TST-999`, precio `45990`, stock `10`, mín `5` | Crea producto activo y registra entrada inicial `0 → 10` | Verificado |
| **CP-04** | Error | Bloqueo de código duplicado | RN-01 | Código repetido `TST-999` | Rechaza en servidor (y respaldado por `UNIQUE` en MySQL) | Verificado |
| **CP-05** | Error | Bloqueo de precio y stocks negativos | RN-02 | Precio `-5000`, stock `-3`, mínimo `-1` | Bloqueado en JavaScript y rechazado en PHP | Verificado |
| **CP-06** | Normal | Búsqueda por código, nombre o categoría | RF-04 | `q = TST-999` | Retorna exactamente el producto coincidente | Verificado |
| **CP-07** | Normal | Entrada de existencias con actualización automática | RF-07 / RN-03 / RN-06 | Entrada `+5` sobre stock `10` | Registra movimiento con fecha y usuario; stock sube a `15` | Verificado |
| **CP-08** | Normal | Salida válida que dispara alerta de stock bajo | RF-07 / RF-08 / RN-06 | Salida `-12` sobre stock `15` (mínimo `5`) | Stock baja a `3` y activa alerta visual de stock bajo | Verificado |
| **CP-09** | Error | Movimiento con cantidad negativa o cero | RN-02 | Entrada `-4` y Salida `0` | Rechazado tanto en cliente como en servidor | Verificado |
| **CP-10** | Límite / Error | Salida mayor al stock disponible | RN-04 | Salida `50` sobre stock `3` | Transacción cancelada (`rollBack`); stock permanece en `3` | Verificado |
| **CP-11** | Límite | Salida exacta que deja stock en `0` | RN-04 / RF-08 | Salida `3` sobre stock `3` | Permitida; stock queda en `0` con estado **Sin stock** | Verificado |
| **CP-12** | Normal / Integridad | Desactivación lógica preservando historial | RF-06 / RN-05 | Desactivar `TST-999` con 4 movimientos | Cambia a `inactivo`; `DELETE` físico es bloqueado por FK `ON DELETE RESTRICT` | Verificado |
| **CP-13** | Error | Movimiento sobre producto inactivo | RN-05 | Entrada `+2` sobre producto desactivado | Operación rechazada en servidor | Verificado |
| **CP-14** | Normal | Edición de precio y descripción | RF-05 | Nuevo precio `39990` y nueva descripción | Actualiza registro conservando código y trazabilidad | Verificado |
