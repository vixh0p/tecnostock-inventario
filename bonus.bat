@echo off
cls
cd /d "%~dp0"
echo === 1. Reconstruyendo base de datos desde sql\tecnostock_inventario.sql ===
"C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "sql\tecnostock_inventario.sql"
if errorlevel 1 (
    echo ERROR al importar SQL. Verifica que MySQL este en verde en XAMPP.
    exit /b 1
)
echo [OK] Base tecnostock_inventario reconstruida desde cero.
echo.
echo === 2. Ejecutando suite automatizada (14 casos de prueba) ===
"C:\xampp\php\php.exe" "tests\run_tests.php"
