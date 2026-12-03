<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once(dirname(__DIR__) . "/libs/respuestaJson.php");
require_once(dirname(__DIR__) . "/libs/validaciones.php");
require_once(__DIR__ . "/sesion.php");

$metodo = isset($_SERVER["REQUEST_METHOD"]) ? $_SERVER["REQUEST_METHOD"] : "";

if ($metodo !== "GET") {
    http_respuesta(HttpStatus::METHOD_NOT_ALLOWED, ["mensaje" => "Método no permitido"]);
    exit;
}

if (!iniciar_sesion_segura()) {
    http_respuesta_server_error("No se pudo iniciar la sesión");
    exit;
}

http_respuesta(HttpStatus::OK, [
    "autenticado" => usuario_es_valido($_SESSION),
    "csrfToken" => usuario_es_valido($_SESSION) ? obtener_token_csrf() : null
]);
?>