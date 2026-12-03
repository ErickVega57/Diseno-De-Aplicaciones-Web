<?php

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

require_once(dirname(__DIR__) . "/servicio/archivosServicio.php");

if (isset($variables_ruta)) {
    $segmentos = $variables_ruta;
} else {
    $ruta = isset($_GET[$parametro_ruta]) ? $_GET[$parametro_ruta] : "";
    $segmentos = getVariables($ruta);
}

$recurso = isset($segmentos[0]) ? $segmentos[0] : null; // archivos
$subrecurso = isset($segmentos[1]) ? $segmentos[1] : null; // logs o img

// logs/xml o logs/doc
// img/{id}
// GET img{id} descargar imagen del producto id
// POST y _FILE['archivo'] img{id} subir imagen del producto id
$identificador = isset($segmentos[2]) ? $segmentos[2] : null; 

$formatos_logs_validos = ["xls", "docx"];

$es_ruta_logs = count($segmentos) === 3
    && $recurso === $recurso_archivos
    && $subrecurso === "logs";

$es_exportar_logs = $es_ruta_logs
    && $identificador !== null
    && in_array($identificador, $formatos_logs_validos, true);

$es_ruta_imagen = count($segmentos) === 3
    && $recurso === $recurso_archivos
    && $subrecurso === "img";

$es_imagen_id = $es_ruta_imagen
    && $identificador !== null
    && ctype_digit($identificador)
    && (int) $identificador > 0;

$id_imagen = $es_imagen_id ? (int) $identificador : null;
$es_ruta_valida = $es_ruta_logs || $es_ruta_imagen;

if (!$es_ruta_valida) {
    http_respuesta(HttpStatus::NOT_FOUND, ["mensaje" => "No se encontró la ruta solicitada"]);
    exit;
}

// Revisa si llegó un archivo real en $_FILES["archivo"]
$recibe_archivo = isset($_FILES["archivo"])
    && isset($_FILES["archivo"]["error"])
    && $_FILES["archivo"]["error"] !== UPLOAD_ERR_NO_FILE;

if ($metodo === "POST" && $es_ruta_imagen) {
    $archivo_recibido = isset($_FILES["archivo"]) ? $_FILES["archivo"] : [];
   

    if (!$es_imagen_id) {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "ID de producto no válido"]);
        exit;
    }

    if (!$recibe_archivo) {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "No se recibió un archivo en el campo 'archivo'"]);
        exit;
    }

    if ($archivo_recibido["error"] !== UPLOAD_ERR_OK) {
        http_respuesta(HttpStatus::CLIENT_ERROR, [
            "mensaje" => "Error al recibir el archivo",
            "error" => $archivo_recibido["error"]
        ]);
        exit;
    }

    manejar_subir_imagen(["id" => $id_imagen, "archivo" => $archivo_recibido]);
    exit;
}

if ($recibe_archivo) {
    if ($metodo !== "POST") {
        http_respuesta(HttpStatus::METHOD_NOT_ALLOWED, ["mensaje" => "La subida de archivos requiere POST"]);
        exit;
    }

    if ($_FILES["archivo"]["error"] !== UPLOAD_ERR_OK) {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "Error al recibir el archivo", "error" => $_FILES["archivo"]["error"]]);
        exit;
    }

    if ($es_imagen_id) {
        manejar_subir_imagen(["id" => $id_imagen, "archivo" => $_FILES["archivo"]]);
    } else {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "Solo se permite subir archivos en archivos/img/{id}"]);
    }
    exit;
}

if ($metodo !== "GET") {
    http_respuesta(HttpStatus::METHOD_NOT_ALLOWED, ["mensaje" => "Método no permitido"]);
    exit;
}

if ($es_exportar_logs) {
    manejar_exportar_logs(["formato" => $identificador]);
} elseif ($es_imagen_id) {
    manejar_obtener_imagen(["id" => $id_imagen]);
} elseif ($es_ruta_logs) {
    http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "Formato de logs no válido. Use 'xls' o 'docx'"]);
    exit;
} elseif ($es_ruta_imagen) {
    http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "Identificador de imagen no válido"]);
    exit;
}