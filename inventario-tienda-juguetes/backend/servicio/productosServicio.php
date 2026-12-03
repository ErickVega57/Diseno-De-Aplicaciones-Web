<?php

// Conexion para inyectar en el modelo
require_once(dirname(__DIR__) . "/config/conexion.php");

// Inyectar el modelo
require_once(dirname(__DIR__) . "/modelo/productoModelo.php");

// Utilidades
require_once(dirname(__DIR__) . "/libs/respuestaJson.php");
require_once(dirname(__DIR__) . "/libs/validaciones.php");

function manejar_consultar_producto($body){
    global $conn;
    $id = $body["id"];

    if (!validar_id($id)) {
        return;
    }
    
    $respuesta = consultar_pedido($conn, $id);

    if($respuesta["ok"]){
        http_respuesta(HttpStatus::OK, [
            "mensaje" => "Producto consultado correctamente",
            "producto" => producto_formato_api($respuesta["producto"])
        ]);
        return;
    }
    if(($respuesta["error"] ?? "") === "no encontrado"){
        http_respuesta(HttpStatus::NOT_FOUND,[
            "mensaje" => "No se encontró un producto con ese ID"
        ]);
        return;
    }
    
    http_respuesta_server_error($respuesta["mensaje"]);
}

function manejar_listar_todos(){
    global $conn;

    //LLAMAR A MODELO
    $respuesta = listar_todos($conn);
    
    if($respuesta["ok"]){
        http_respuesta(HttpStatus::OK, [
            "mensaje" => "Productos listados correctamente",
            "productos" => array_map("producto_formato_api", $respuesta["productos"])
        ]);
    }else {
        http_respuesta_server_error($respuesta["mensaje"]);
    }
    
}

function manejar_listar_disponibles(){
    global $conn;

    //LLAMAR A MODELO
    $respuesta = listar_disponibles($conn);
    
    if($respuesta["ok"]){
        http_respuesta(HttpStatus::OK, [
            "mensaje" => "Productos disponibles listados correctamente",
            "productos" => array_map("producto_formato_api", $respuesta["productos"])
        ]);
    }else {
        http_respuesta_server_error($respuesta["mensaje"]);
    }
    
}

function manejar_eliminar_producto($body){
    global $conn;
    $id = $body["id"];

    if (!validar_id($id)) {
        return;
    }

    //LLAMAR AL MODELO
    $respuesta = eliminar_producto($conn, $id);

    if($respuesta["ok"]){
        http_respuesta(HttpStatus::OK, [
            "mensaje" => "Producto eliminado correctamente"
        ]);
        return;
    }

    if(($respuesta["error"] ?? "") === "no encontrado"){
        http_respuesta(HttpStatus::NOT_FOUND,[
            "mensaje" => "No se encontró un producto con ese ID"
        ]);
        return;
    }

    http_respuesta_server_error($respuesta["mensaje"]);
}

function manejar_actualizar_producto($producto){

    global $conn;
    $id = $producto["id"];
    $nombreEntrada = $producto["nombre"];
    $imagenEntrada = $producto["nombreImagen"];
    $categoriaEntrada = $producto["categoria"];
    $precio = $producto["precio"];
    $stock = $producto["stock"];

    if (!validar_id($id)) {
        return;
    }

    if (!validar_nombre($nombreEntrada)) {
        return;
    }
    $nombre = trim($nombreEntrada);

    $categoria = is_string($categoriaEntrada) ? normalizar_categoria($categoriaEntrada) : null;
    if (!validar_categoria($categoria)) {
        return;
    }

    if (!validar_precio($precio)) {
        return;
    }

    if (!validar_stock($stock)) {
        return;
    }

    $nombreImagen = is_string($imagenEntrada) ? trim($imagenEntrada) : null;
    if (!validar_imagen($nombreImagen)) {
        return;
    }

    if (!$conn) {
        http_respuesta_server_error("No se pudo establecer conexión con la base de datos");
        return;
    }

    //LLAMAR AL MODELO
    $respuesta = actualizar_producto($conn, $id, $nombre, $precio, $stock, $nombreImagen, $categoria);

    if($respuesta["ok"]){
        http_respuesta(HttpStatus::OK, [
            "mensaje" => "Producto actualizado correctamente",
            "producto" => producto_formato_api($respuesta["producto"])
        ]);
        return;
    }
    if(($respuesta["error"] ?? "") === "no encontrado"){
        http_respuesta(HttpStatus::NOT_FOUND,[
            "mensaje" => "No se encontró un producto con ese ID"
        ]);
        return;
    }
    
    http_respuesta_server_error($respuesta["mensaje"]);

}

function manejar_registro_producto($producto){
    global $conn;

    $nombreEntrada = $producto["nombre"];
    $imagenEntrada = $producto["nombreImagen"];
    $categoriaEntrada = $producto["categoria"];
    $precio = $producto["precio"];
    $stock = $producto["stock"];

    // VALIDAR ENTRADAS
    if (!validar_nombre($nombreEntrada)) {
        return;
    }
    $nombre = trim($nombreEntrada);

    $categoria = is_string($categoriaEntrada) ? normalizar_categoria($categoriaEntrada) : null;
    if (!validar_categoria($categoria)) {
        return;
    }

    if (!validar_precio($precio)) {
        return;
    }

    if (!validar_stock($stock)) {
        return;
    }

    $nombreImagen = is_string($imagenEntrada) ? trim($imagenEntrada) : null;
    if (!validar_imagen($nombreImagen)) {
        return;
    }

    if (!$conn) {
        http_respuesta_server_error("No se pudo establecer conexión con la base de datos");
        return;
    }

    //LLAMAR AL MODELO
    $respuesta = registrar_producto($conn, $nombre, $precio, $stock, $nombreImagen, $categoria);

    if($respuesta["ok"]){
        http_respuesta(HttpStatus::CREATED, [
            "mensaje" => "Producto creado correctamente",
            "producto" => producto_formato_api($respuesta["producto"])
        ]);
    } else {
        http_respuesta_server_error($respuesta["mensaje"]);
    }
}


function producto_formato_api(array $producto) {
    return [
        "id" => (int) ($producto["id"] ?? 0),
        "nombre" => (string) ($producto["nombre"] ?? ""),
        "precio" => (float) ($producto["precio"] ?? 0),
        "stock" => (int) ($producto["stock"] ?? 0),
        "nombreImagen" => (string) ($producto["nombre_imagen"] ?? $producto["nombreImagen"] ?? ""),
        "categoria" => (string) ($producto["categoria"] ?? "")
    ];
}

function validar_id($id) {
    if (!id_valido($id)) {
        http_respuesta_bad_request("El ID del producto no es válido");
        return false;
    }

    return true;
}

function validar_nombre($nombre) {
    if (!is_string($nombre) || !nombre_valido(trim($nombre))) {
        http_respuesta_bad_request("El nombre del producto no es válido");
        return false;
    }

    return true;
}

function validar_categoria($categoria) {
    if (!categoria_valida($categoria)) {
        http_respuesta_bad_request("La categoría no es válida");
        return false;
    }

    return true;
}

function validar_precio($precio) {
    if (!precio_valido($precio)) {
        http_respuesta_bad_request('El precio debe ser mayor o igual a $0.50.');
        return false;
    }

    return true;
}

function validar_stock($stock) {
    if (!stock_valido($stock)) {
        http_respuesta_bad_request("El stock debe ser un entero válido mayor o igual a 0");
        return false;
    }

    return true;
}

function validar_imagen($imagen) {
    if (!imagen_valida($imagen)) {
        http_respuesta_bad_request("La imagen no tiene el formato correcto");
        return false;
    }

    return true;
}


?>