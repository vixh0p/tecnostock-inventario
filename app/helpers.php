<?php
declare(strict_types=1);

/**
 * Funciones auxiliares de seguridad, formato, flash messages y validacion.
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formato_clp(float|int|string $monto): string
{
    return '$' . number_format((float) $monto, 0, ',', '.');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function validar_csrf(?string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $tipo, string $mensaje, ?array $extra = null): void
{
    $_SESSION['flash'] = [
        'tipo'    => $tipo,
        'mensaje' => $mensaje,
        'extra'   => $extra,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Devuelve clase visual, etiqueta e icono segun el nivel de stock del producto.
 */
function estado_stock_info(int $stockActual, int $stockMinimo, string $estado): array
{
    if ($estado !== 'activo') {
        return [
            'nivel' => 'inactivo',
            'badge' => 'text-bg-secondary',
            'texto' => 'Desactivado',
            'icono' => 'bi-pause-circle',
        ];
    }

    if ($stockActual === 0) {
        return [
            'nivel' => 'critico',
            'badge' => 'text-bg-danger',
            'texto' => 'Sin stock',
            'icono' => 'bi-exclamation-octagon-fill',
        ];
    }

    if ($stockActual < $stockMinimo) {
        return [
            'nivel' => 'bajo',
            'badge' => 'text-bg-danger',
            'texto' => 'Stock bajo',
            'icono' => 'bi-exclamation-triangle-fill',
        ];
    }

    if ($stockActual === $stockMinimo) {
        return [
            'nivel' => 'alerta',
            'badge' => 'text-bg-warning',
            'texto' => 'En el minimo',
            'icono' => 'bi-info-circle-fill',
        ];
    }

    return [
        'nivel' => 'ok',
        'badge' => 'text-bg-success',
        'texto' => 'Stock saludable',
        'icono' => 'bi-check-circle-fill',
    ];
}

function validar_entero_no_negativo(mixed $valor): ?int
{
    if ($valor === null || $valor === '') {
        return null;
    }
    $filtrado = filter_var($valor, FILTER_VALIDATE_INT);
    if ($filtrado === false || $filtrado < 0) {
        return null;
    }
    return (int) $filtrado;
}

function validar_precio_no_negativo(mixed $valor): ?float
{
    if ($valor === null || $valor === '') {
        return null;
    }
    $normalizado = str_replace(',', '.', trim((string) $valor));
    $filtrado = filter_var($normalizado, FILTER_VALIDATE_FLOAT);
    if ($filtrado === false || $filtrado < 0) {
        return null;
    }
    return round((float) $filtrado, 2);
}
