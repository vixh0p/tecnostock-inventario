<?php
declare(strict_types=1);

/**
 * Configuracion y fabrica de conexion PDO para MySQL (XAMPP / local).
 * Usa consultas preparadas nativas y manejo estricto de excepciones.
 */

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('TECNOSTOCK_DB_HOST') ?: '127.0.0.1');
    define('DB_PORT', getenv('TECNOSTOCK_DB_PORT') ?: '3306');
    define('DB_NAME', getenv('TECNOSTOCK_DB_NAME') ?: 'tecnostock_inventario');
    define('DB_USER', getenv('TECNOSTOCK_DB_USER') ?: 'root');
    define('DB_PASS', getenv('TECNOSTOCK_DB_PASS') ?: '');
    define('DB_CHARSET', 'utf8mb4');
}

function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[TecnoStock DB Error] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw $e;
        }
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error de conexion - TecnoStock</title>'
           . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
           . '<body class="bg-light d-flex align-items-center min-vh-100"><div class="container" style="max-width:560px">'
           . '<div class="card border-danger shadow-sm"><div class="card-body p-4">'
           . '<h1 class="h5 text-danger mb-2">No se pudo conectar a la base de datos</h1>'
           . '<p class="text-muted mb-3">Verifica que MySQL este iniciado en XAMPP y que hayas importado el script <code>sql/tecnostock_inventario.sql</code>.</p>'
           . '<a href="login.php" class="btn btn-outline-primary btn-sm">Reintentar</a>'
           . '</div></div></div></body></html>';
        exit;
    }
}
