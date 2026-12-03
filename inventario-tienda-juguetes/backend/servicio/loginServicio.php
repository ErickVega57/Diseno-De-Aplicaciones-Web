<?php

require_once(dirname(__DIR__) . "/config/conexion.php");
require_once(dirname(__DIR__) . "/modelo/loginModelo.php");

function autenticar_usuario_por_correo($email, $contrasena){
    global $conn;

    if (!is_string($email) || !is_string($contrasena)) {
        return [
            "ok" => false,
            "error" => "credenciales invalidas"
        ];
    }

    $respuesta = consultar_hash_usuario($conn, $email);

    if (!$respuesta["ok"]) {
        if (($respuesta["error"] ?? "") === "no encontrado") {
            return [
                "ok" => false,
                "error" => "credenciales invalidas"
            ];
        }

        return $respuesta;
    }

    if (!password_verify($contrasena, $respuesta["password_hash"])) {
        return [
            "ok" => false,
            "error" => "credenciales invalidas"
        ];
    }

    limpiar_intentos_login();
    return [
        "ok" => true
    ];
}

?>