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

?>
