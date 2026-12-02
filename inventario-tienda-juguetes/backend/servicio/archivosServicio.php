<?php

require_once(dirname(__DIR__) . "/config/conexion.php");

// Inyectar el modelo
require_once(dirname(__DIR__) . "/modelo/archivosModelo.php");

// Utilidades
include(dirname(__DIR__) . "/libs/respuestaJson.php");
include(dirname(__DIR__) . "/libs/validaciones.php");


function manejar_subir_imagen($parametros) {
    subir_imagen($parametros);
}

function  manejar_obtener_imagen($parametros) {
    obtener_imagen($parametros);
}


function manejar_exportar_logs($parametros) {
    global $conn;
    $formato = $parametros["formato"];

    $respuesta = obtener_logs($conn);

    if(!$respuesta["ok"]){
        http_respuesta_server_error("Error al leer los logs");
        return;
    }

    if ($formato === "xls"){
        generarXLS($respuesta["logs"]);
    } elseif($formato === "docx"){
        generarDOC($respuesta["logs"]);
    } else {
        http_respuesta_bad_request(["mensaje" => "El formato del archivo no es válido"]);
    }

}

function generarXLS($logs) {
    $tabla = '<html><head><meta charset="UTF-8"></head><body>';
    $tabla .= '<table border="1">';
    $tabla .= '<tr>'
        . '<td>id</td>'
        . '<td>producto_id</td>'
        . '<td>accion</td>'
        . '<td>nombre_anterior</td>'
        . '<td>nombre_nuevo</td>'
        . '<td>precio_anterior</td>'
        . '<td>precio_nuevo</td>'
        . '<td>stock_anterior</td>'
        . '<td>stock_nuevo</td>'
        . '<td>fecha_evento</td>'
        . '</tr>';

    foreach ($logs as $log) {
        $id             = htmlspecialchars($log["id"], ENT_QUOTES, "UTF-8");
        $productoId     = htmlspecialchars($log["producto_id"], ENT_QUOTES, "UTF-8");
        $accion         = htmlspecialchars($log["accion"], ENT_QUOTES, "UTF-8");
        $nombreAnterior = htmlspecialchars($log["nombre_anterior"], ENT_QUOTES, "UTF-8");
        $nombreNuevo    = htmlspecialchars($log["nombre_nuevo"], ENT_QUOTES, "UTF-8");
        $precioAnterior = htmlspecialchars($log["precio_anterior"], ENT_QUOTES, "UTF-8");
        $precioNuevo    = htmlspecialchars($log["precio_nuevo"], ENT_QUOTES, "UTF-8");
        $stockAnterior  = htmlspecialchars($log["stock_anterior"], ENT_QUOTES, "UTF-8");
        $stockNuevo     = htmlspecialchars($log["stock_nuevo"], ENT_QUOTES, "UTF-8");
        $fechaEvento    = htmlspecialchars($log["fecha_evento"], ENT_QUOTES, "UTF-8");

        $tabla .= '<tr>'
            . "<td>{$id}</td>"
            . "<td>{$productoId}</td>"
            . "<td>{$accion}</td>"
            . "<td>{$nombreAnterior}</td>"
            . "<td>{$nombreNuevo}</td>"
            . "<td>{$precioAnterior}</td>"
            . "<td>{$precioNuevo}</td>"
            . "<td>{$stockAnterior}</td>"
            . "<td>{$stockNuevo}</td>"
            . "<td>{$fechaEvento}</td>"
            . '</tr>';
    }

    $tabla .= '</table>';
    $tabla .= '</body></html>';

    header('Content-Type: application/force-download');
    header('Content-Disposition: attachment; filename="logs_inventario.xls"');
    header('Content-Transfer-Encoding: binary');
    print $tabla;
}

function generarDOC($logs) {
    $doc = '<html><head><meta charset="UTF-8"></head><body>';
    $doc .= '<h2>Historial de Logs de Inventario</h2>';

    foreach ($logs as $log) {
        $id             = htmlspecialchars($log["id"], ENT_QUOTES, "UTF-8");
        $productoId     = htmlspecialchars($log["producto_id"], ENT_QUOTES, "UTF-8");
        $accion         = htmlspecialchars($log["accion"], ENT_QUOTES, "UTF-8");
        $nombreAnterior = htmlspecialchars($log["nombre_anterior"], ENT_QUOTES, "UTF-8");
        $nombreNuevo    = htmlspecialchars($log["nombre_nuevo"], ENT_QUOTES, "UTF-8");
        $precioAnterior = htmlspecialchars($log["precio_anterior"], ENT_QUOTES, "UTF-8");
        $precioNuevo    = htmlspecialchars($log["precio_nuevo"], ENT_QUOTES, "UTF-8");
        $stockAnterior  = htmlspecialchars($log["stock_anterior"], ENT_QUOTES, "UTF-8");
        $stockNuevo     = htmlspecialchars($log["stock_nuevo"], ENT_QUOTES, "UTF-8");
        $fechaEvento    = htmlspecialchars($log["fecha_evento"], ENT_QUOTES, "UTF-8");

        $doc .= "<p>"
            . "<b>Log #{$id}</b> | Acción: <em>{$accion}</em> | Producto ID: {$productoId} | Fecha: {$fechaEvento}<br>"
            . "Nombre: {$nombreAnterior} &rarr; {$nombreNuevo} | "
            . "Precio: {$precioAnterior} &rarr; {$precioNuevo} | "
            . "Stock: {$stockAnterior} &rarr; {$stockNuevo}"
            . "</p>";
    }

    $doc .= '</body></html>';

    header('Content-Type: application/force-download');
    header('Content-Disposition: attachment; filename="logs_inventario.doc"');
    header('Content-Transfer-Encoding: binary');
    print $doc;
}


function obtener_directorio_imagenes() {
    $directorio = dirname(__DIR__) . "/archivos_subidos";

    if (!is_dir($directorio)) {
        mkdir($directorio, 0755, true);
    }

    return $directorio . DIRECTORY_SEPARATOR;
}

function subir_imagen($parametros) {
    $id = (int) $parametros["id"];
    $archivo = $parametros["archivo"];

    if ($id <= 0) {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "ID de producto no válido"]);
        return;
    }

    if (!isset($archivo["error"]) || $archivo["error"] !== UPLOAD_ERR_OK) {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "Error al subir el archivo"]);
        return;
    }

    $directorio = obtener_directorio_imagenes();

    // Eliminar imágenes previas asociadas a este ID de producto para no dejar duplicados
    foreach (glob($directorio . '*.' . $id) as $archivoAnterior) {
        if (is_file($archivoAnterior)) {
            unlink($archivoAnterior);
        }
    }

    $nombre = basename(str_replace('\\', '/', $archivo["name"]));
    $destino = $directorio . $nombre . '.' . $id;
    error_log("[subir_imagen] guardando archivo: " . json_encode([
        "id" => $id,
        "nombre" => $nombre,
        "destino" => $destino
    ], JSON_UNESCAPED_UNICODE));

    if (!move_uploaded_file($archivo["tmp_name"], $destino)) {
        error_log("[subir_imagen] move_uploaded_file falló para id=" . $id);
        http_respuesta_server_error("No se pudo guardar la imagen");
        return;
    }

    error_log("[subir_imagen] archivo guardado correctamente para id=" . $id);
    http_respuesta(HttpStatus::OK, [
        "mensaje" => "Imagen subida correctamente",
        "id" => $id,
        "archivo" => $nombre
    ]);
}

function obtener_imagen($parametros) {
    $id = (int) $parametros["id"];

    if ($id <= 0) {
        http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => "ID de producto no válido"]);
        return;
    }

    $directorio = obtener_directorio_imagenes();
    $sufijoId = (string) $id;

    foreach (glob($directorio . '*.' . $sufijoId) as $ruta) {
        if (!is_file($ruta)) {
            continue;
        }

        $nombre = basename($ruta);
        $nombreOriginal = substr($nombre, 0, -(strlen($sufijoId) + 1));

        $tipoContenido = function_exists("mime_content_type")
            ? mime_content_type($ruta)
            : false;

        if (!$tipoContenido) {
            $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
            $tiposContenido = [
                "jpg" => "image/jpeg",
                "jpeg" => "image/jpeg",
                "png" => "image/png",
                "gif" => "image/gif",
                "webp" => "image/webp"
            ];
            $tipoContenido = isset($tiposContenido[$extension])
                ? $tiposContenido[$extension]
                : "application/octet-stream";
        }

        header("Content-Type: " . $tipoContenido);
        header(
            "Content-Disposition: inline; filename*=UTF-8''" .
            rawurlencode($nombreOriginal)
        );
        header("X-Content-Type-Options: nosniff");

        readfile($ruta);
        exit;
    }

    http_respuesta(HttpStatus::NOT_FOUND, ["mensaje" => "Archivo no encontrado"]);
}



?>