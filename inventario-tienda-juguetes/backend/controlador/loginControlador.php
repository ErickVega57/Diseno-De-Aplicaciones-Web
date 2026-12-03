<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once(dirname(__DIR__) . "/config/variables.php");
require_once(dirname(__DIR__) . "/libs/respuestaJson.php");
require_once(dirname(__DIR__) . "/auth/sesion.php");

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";

if ($metodo === "GET") {
    if (!iniciar_sesion_segura()) {
        http_respuesta_server_error("No se pudo iniciar la sesión");
        exit;
    }

    http_respuesta(HttpStatus::OK, [
        "csrfToken" => obtener_token_csrf()
    ]);
    exit;
}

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

$encabezado_contenido = isset($_SERVER["CONTENT_TYPE"]) ? $_SERVER["CONTENT_TYPE"] : "";
$tipo_contenido = strtolower(trim(explode(";", $encabezado_contenido, 2)[0]));

if ($tipo_contenido !== $tipo_contenido_json) {
    http_respuesta(HttpStatus::CLIENT_ERROR, [
        "mensaje" => "El Content-Type debe ser application/json"
    ]);
    exit;
}

$datos_recibidos = json_decode(file_get_contents("php://input"));
if (json_last_error() !== JSON_ERROR_NONE || !is_object($datos_recibidos)) {
    http_respuesta(HttpStatus::CLIENT_ERROR, [
        "mensaje" => "El cuerpo de la petición contiene datos JSON inválidos"
    ]);
    exit;
}

$datos_recibidos = get_object_vars($datos_recibidos);
$email = isset($datos_recibidos["email"]) ? $datos_recibidos["email"] : "";
$contrasena = isset($datos_recibidos["contrasena"]) ? $datos_recibidos["contrasena"] : "";

if (
    !is_string($email)
    || trim($email) === ""
    || strlen($email) > 255
    || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
    || !is_string($contrasena)
    || $contrasena === ""
    || strlen($contrasena) > 100
) {
    http_respuesta(HttpStatus::CLIENT_ERROR, [
        "mensaje" => "El correo o la contraseña no tienen un formato válido"
    ]);
    exit;
}

$email = trim($email);
require_once(dirname(__DIR__) . "/servicio/loginServicio.php");
$respuesta = autenticar_usuario_por_correo($email, $contrasena);

if (($respuesta["error"] ?? "") === "db error") {
    http_respuesta_server_error($respuesta["mensaje"]);
    exit;
}

if (!$respuesta["ok"]) {
    http_respuesta(HttpStatus::UNAUTHORIZED, [
        "mensaje" => "Correo o contraseña incorrectos",
        "autenticado" => false
    ]);
    exit;
}

if (!iniciar_sesion_segura()) {
    http_respuesta_server_error("No se pudo iniciar la sesión");
    exit;
}

if (!session_regenerate_id(true)) {
    http_respuesta_server_error("No se pudo renovar el identificador de sesión");
    exit;
}

$_SESSION["valido"] = true;
obtener_token_csrf();

http_respuesta(HttpStatus::OK, [
    "mensaje" => "Inicio de sesión correcto",
    "autenticado" => true
]);
?>