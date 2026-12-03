<?php
header("Content-Type: application/json; charset=utf-8");

require_once(dirname(__DIR__) . "/config/variables.php");
require_once(dirname(__DIR__) . "/config/funciones.php");
require_once(dirname(__DIR__) . "/libs/respuestaJson.php");
require_once(dirname(__DIR__) . "/libs/validaciones.php");
require_once(dirname(__DIR__) . "/auth/sesion.php");

$metodo = $_SERVER["REQUEST_METHOD"] ?? "";

if (!iniciar_sesion_segura()) {
    http_respuesta_server_error("No se pudo iniciar la sesión");
    exit;
}

if (!usuario_es_valido($_SESSION)) {
    http_respuesta(HttpStatus::UNAUTHORIZED, [
        "mensaje" => "Es necesario iniciar sesión"
    ]);
    exit;
}

if ($metodo !== "GET" && !validar_token_csrf()) {
    http_respuesta(HttpStatus::FORBIDDEN, ["mensaje" => "La solicitud no es válida"]);
    exit;
}

require_once(dirname(__DIR__) . "/servicio/productosServicio.php");

if (isset($variables_ruta)) {
    $segmentos = $variables_ruta;
} else {
    $ruta = isset($_GET[$parametro_ruta]) ? $_GET[$parametro_ruta] : "";
    $segmentos = getVariables($ruta);
}
$recurso = isset($segmentos[0]) ? $segmentos[0] : null;
$variable_de_ruta = isset($segmentos[1]) ? $segmentos[1] : null;


$es_ruta_coleccion = (count($segmentos) === 1 && $recurso === $recurso_productos);

$hay_variable_de_ruta = count($segmentos) === 2
    && $recurso === $recurso_productos
    && $variable_de_ruta !== null
    && $variable_de_ruta !== "";

$es_disponibles = $hay_variable_de_ruta && $variable_de_ruta === "disponibles";

$es_id_valido = $hay_variable_de_ruta
    && !$es_disponibles
    && ctype_digit($variable_de_ruta)
    && (int) $variable_de_ruta > 0;

$id_ruta = $es_id_valido ? (int) $variable_de_ruta : null;

if ($metodo === "GET") {
    if (!$es_ruta_coleccion && !$hay_variable_de_ruta) {
        http_respuesta(HttpStatus::NOT_FOUND, ["mensaje" => "No se encontró la ruta solicitada"]);
        exit;
    }

    if ($es_disponibles) {
        manejar_listar_disponibles();
    } elseif ($es_id_valido) {
        manejar_consultar_producto(["id" => $id_ruta]);
    } elseif ($es_ruta_coleccion) {
        manejar_listar_todos();
    } else {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "Identificador de producto no válido"]);
        exit;
    }

} elseif ($metodo === "POST") {
    if (!$es_ruta_coleccion) {
        http_respuesta(HttpStatus::NOT_FOUND, ["mensaje" => "No se encontró la ruta solicitada"]);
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

    $cuerpo = [
        "nombre" => isset($datos_recibidos["nombre"]) ? $datos_recibidos["nombre"] : "",
        "precio" => isset($datos_recibidos["precio"]) ? $datos_recibidos["precio"] : null,
        "stock" => isset($datos_recibidos["stock"]) ? $datos_recibidos["stock"] : null,
        "nombreImagen" => isset($datos_recibidos["nombreImagen"]) ? $datos_recibidos["nombreImagen"] : "",
        "categoria" => isset($datos_recibidos["categoria"]) ? $datos_recibidos["categoria"] : ""
    ];
    manejar_registro_producto($cuerpo);
    
} elseif ($metodo === "PUT") {
    if (!$hay_variable_de_ruta) {
        http_respuesta(HttpStatus::NOT_FOUND, ["mensaje" => "No se encontró la ruta solicitada"]);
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

    $cuerpo = [
        "id"  => $id_ruta,
        "nombre" => isset($datos_recibidos["nombre"]) ? $datos_recibidos["nombre"] : "",
        "precio" => isset($datos_recibidos["precio"]) ? $datos_recibidos["precio"] : null,
        "stock"  => isset($datos_recibidos["stock"]) ? $datos_recibidos["stock"] : null,
        "nombreImagen" => isset($datos_recibidos["nombreImagen"]) ? $datos_recibidos["nombreImagen"] : "",
        "categoria" => isset($datos_recibidos["categoria"]) ? $datos_recibidos["categoria"] : ""
    ];
    manejar_actualizar_producto($cuerpo);
} elseif ($metodo === "DELETE") {
    if (!$hay_variable_de_ruta) {
        http_respuesta(HttpStatus::NOT_FOUND, ["mensaje" => "No se encontró la ruta solicitada"]);
        exit;
    }

    manejar_eliminar_producto(["id" => $id_ruta]);
} else {
    http_respuesta(HttpStatus::METHOD_NOT_ALLOWED, ["mensaje" => "Método no permitido"]);
    exit;
}
?>