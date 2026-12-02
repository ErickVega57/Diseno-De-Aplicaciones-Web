<?php

require_once(dirname(__DIR__) . "../../config/variables.php");
require_once(dirname(__DIR__) . "../../config/funciones.php");

$metodo = isset($_SERVER["REQUEST_METHOD"]) ? $_SERVER["REQUEST_METHOD"] : "";
$ruta = isset($_GET[$parametro_ruta]) ? $_GET[$parametro_ruta] : "";
$variables_ruta = getVariables($ruta);
$recurso = isset($variables_ruta[0]) ? $variables_ruta[0] : null;

$recursos_permitidos = $recursos_disponibles;
$controlador_archivo = null;

if (isset($recurso) && in_array($recurso, $recursos_permitidos, true)) {
    $controlador = $recurso . $controlador_extension;
    $controlador_archivo = dirname(__DIR__, 2) . "/controlador/" . $controlador;
}

if (!isset($controlador_archivo) || !is_file($controlador_archivo)) {
    require_once(dirname(__DIR__) . "../../libs/respuestaJson.php");
    http_respuesta(HttpStatus::NOT_FOUND, [
        "mensaje" => "No se encontró la ruta solicitada"
    ]);
    exit;
}

require $controlador_archivo;

?>