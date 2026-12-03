<?php

function iniciar_sesion_segura(): bool {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return true;
    }

    $duracion_sesion = 8 * 60 * 60;
    $conexion_segura = isset($_SERVER["HTTPS"])
        && $_SERVER["HTTPS"] !== ""
        && strtolower($_SERVER["HTTPS"]) !== "off";

    if (ini_set("session.use_strict_mode", "1") === false
        || ini_set("session.use_only_cookies", "1") === false
        || ini_set("session.gc_maxlifetime", (string) $duracion_sesion) === false
    ) {
        return false;
    }

    session_name("inventario_sesion");

    if (!session_set_cookie_params([
        "lifetime" => $duracion_sesion,
        "path" => "/",
        "secure" => $conexion_segura,
        "httponly" => true,
        "samesite" => "Lax"
    ])) {
        return false;
    }

    return session_start();
}

function obtener_token_csrf(): string {
    if (!isset($_SESSION["token_csrf"]) || !is_string($_SESSION["token_csrf"])) {
        $_SESSION["token_csrf"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["token_csrf"];
}

function validar_token_csrf(): bool {
    $token_recibido = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

    return is_string($token_recibido)
        && isset($_SESSION["token_csrf"])
        && is_string($_SESSION["token_csrf"])
        && hash_equals($_SESSION["token_csrf"], $token_recibido);
}

function verificar_bloqueo_login(): array {
    $ahora = time();
    $bloqueado_hasta = $_SESSION["login_bloqueo_hasta"] ?? 0;

    if ($ahora < $bloqueado_hasta) {
        return [
            "bloqueado" => true,
            "segundos_restantes" => $bloqueado_hasta - $ahora
        ];
    }

    return [
        "bloqueado" => false,
        "segundos_restantes" => 0
    ];
}

function registrar_intento_fallido_login(int $max_intentos = 3, int $segundos_bloqueo = 60): array {
    $intentos = ($_SESSION["login_intentos"] ?? 0) + 1;

    if ($intentos >= $max_intentos) {
        $_SESSION["login_bloqueo_hasta"] = time() + $segundos_bloqueo;
        $_SESSION["login_intentos"] = 0;

        return [
            "bloqueado" => true,
            "segundos_restantes" => $segundos_bloqueo,
            "intentos_restantes" => 0
        ];
    }

    $_SESSION["login_intentos"] = $intentos;

    return [
        "bloqueado" => false,
        "segundos_restantes" => 0,
        "intentos_restantes" => $max_intentos - $intentos
    ];
}

function limpiar_intentos_login(): void {
    unset($_SESSION["login_intentos"], $_SESSION["login_bloqueo_hasta"]);
}
?>
