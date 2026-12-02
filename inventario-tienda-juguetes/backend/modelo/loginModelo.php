<?php

function consultar_hash_usuario($conn, $email){
    $sql = "CALL sp_consultar_hash_usuario(?)";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [
            "ok" => false,
            "mensaje" => "Error al preparar la consulta",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_param($stmt, "s", $email);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return [
            "ok" => false,
            "mensaje" => "Error al ejecutar la consulta",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_result($stmt, $password_hash);
    $resultado = mysqli_stmt_fetch($stmt);

    if ($resultado === null) {
        mysqli_stmt_close($stmt);
        return [
            "ok" => false,
            "mensaje" => "Usuario no encontrado",
            "error" => "no encontrado"
        ];
    }

    if ($resultado === false) {
        mysqli_stmt_close($stmt);
        return [
            "ok" => false,
            "mensaje" => "Error al leer el resultado de la consulta",
            "error" => "db error"
        ];
    }

    mysqli_stmt_close($stmt);

    return [
        "ok" => true,
        "mensaje" => "Hash de usuario consultado correctamente",
        "password_hash" => $password_hash
    ];
}

?>