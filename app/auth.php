<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Gestion de sesiones seguras y autenticacion del encargado de inventario.
 */

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function require_login(): array
{
    iniciar_sesion_segura();
    $usuario = usuario_actual();
    if (!$usuario) {
        set_flash('warning', 'Debes iniciar sesion para acceder al sistema TecnoStock.');
        redirect('login.php');
    }
    return $usuario;
}

/**
 * Autentica un usuario contra MySQL verificando estado activo y hash bcrypt.
 */
function autenticar_usuario(PDO $pdo, string $correo, string $clave): array
{
    $correoLimpio = mb_strtolower(trim($correo));

    if ($correoLimpio === '' || !filter_var($correoLimpio, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Ingresa un correo electronico valido.'];
    }

    if ($clave === '') {
        return ['ok' => false, 'error' => 'Ingresa tu contrasena.'];
    }

    $stmt = $pdo->prepare(
        'SELECT id_usuario, nombre, correo, clave, estado
         FROM usuarios
         WHERE LOWER(correo) = :correo
         LIMIT 1'
    );
    $stmt->execute([':correo' => $correoLimpio]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($clave, $user['clave'])) {
        return ['ok' => false, 'error' => 'Credenciales incorrectas. Revisa tu correo y contrasena.'];
    }

    if ($user['estado'] !== 'activo') {
        return ['ok' => false, 'error' => 'Tu cuenta se encuentra desactivada. Contacta al administrador.'];
    }

    return [
        'ok'      => true,
        'usuario' => [
            'id_usuario' => (int) $user['id_usuario'],
            'nombre'     => $user['nombre'],
            'correo'     => $user['correo'],
        ],
    ];
}

function guardar_sesion_usuario(array $usuario): void
{
    iniciar_sesion_segura();
    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuario;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function cerrar_sesion(): void
{
    iniciar_sesion_segura();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
