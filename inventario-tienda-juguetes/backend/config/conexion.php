<?php

require_once(__DIR__ . "/variables.php");
require_once(dirname(__DIR__) . "/libs/respuestaJson.php");

mysqli_report(MYSQLI_REPORT_OFF);
// $conn = mysqli_connect($serividor, $usuario, $contrasena, $base_de_datos);
$conn = mysqli_connect("localhost", "root", "", "tienda_juguetes");

if(!$conn){
    error_log("No se pudo conectar a MySQL: " . mysqli_connect_error());
    http_respuesta_server_error("No se pudo conectar con la base de datos");
    exit;
}

if (!mysqli_set_charset($conn, "utf8mb4")) {
    error_log("No se pudo configurar el charset de MySQL: " . mysqli_error($conn));
    mysqli_close($conn);
    http_respuesta_server_error("No se pudo configurar la conexión con la base de datos");
    exit;
}

?>