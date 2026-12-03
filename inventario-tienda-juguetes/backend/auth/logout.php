<?php
header("Content-Type: application/json; charset=utf-8");

require_once(dirname(__DIR__) . "/libs/respuestaJson.php");
require_once(__DIR__ . "/sesion.php");

$metodo = isset($_SERVER["REQUEST_METHOD"]) ? $_SERVER["REQUEST_METHOD"] : "";

if ($metodo !== "POST") {
    http_respuesta(HttpStatus::METHOD_NOT_ALLOWED, ["mensaje" => "Método no permitido"]);
    exit;
}

if (!iniciar_sesion_segura()) {
    http_respuesta_server_error("No se pudo iniciar la sesión");
    exit;
}

if (!validar_token_csrf()) {
    http_respuesta(HttpStatus::FORBIDDEN, ["mensaje" => "La solicitud no es válida"]);
    exit;
}

$_SESSION = [];
$parametros_cookie = session_get_cookie_params();
$cookie_eliminada = setcookie(session_name(), "", [
    "expires" => time() - 42000,
    "path" => $parametros_cookie["path"],
    "domain" => $parametros_cookie["domain"],
    "secure" => $parametros_cookie["secure"],
    "httponly" => $parametros_cookie["httponly"],
    "samesite" => $parametros_cookie["samesite"]
]);
$sesion_destruida = session_destroy();

if (!$cookie_eliminada || !$sesion_destruida) {
    http_respuesta_server_error("No se pudo cerrar la sesión");
    exit;
}

http_respuesta(HttpStatus::OK, [
    "autenticado" => false
]);
?>