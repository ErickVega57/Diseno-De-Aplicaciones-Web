<?php

function consultar_pedido($conn, $id){
    $sql = "CALL sp_consultar_producto(?)";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [
            "ok" => false,
            "mensaje" => "Error al preparar la consulta",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return [
            "ok" => false,
            "mensaje" => "Error al ejecutar la consulta"
        ];
    }

    mysqli_stmt_bind_result($stmt, $colId, $nombre, $precio, $stock, $nombre_imagen, $categoria);

    $resultado = mysqli_stmt_fetch($stmt);
    if ($resultado === null) {
        mysqli_stmt_close($stmt);
        return [
            "ok" => false,
            "mensaje" => "Registro no encontrado",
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

    $producto = [
        "id" => (int) $colId,
        "nombre" => $nombre,
        "precio" => (float) $precio,
        "stock" => (int) $stock,
        "nombre_imagen" => $nombre_imagen,
        "categoria" => $categoria
    ];

    return [
        "ok" => true,
        "mensaje" => "producto consultado correctamente",
        "producto" => $producto
    ];
}

function registrar_producto($conn, $nombre, $precio, $stock, $nombre_imagen, $categoria){

    $sql = "CALL sp_registrar_producto(?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return [
            "ok" => false,
            "mensaje" => "Error al preparar la consulta",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_param(
        $stmt,
        "sdiss",
        $nombre,
        $precio,
        $stock,
        $nombre_imagen,
        $categoria
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se ha podido registrar el producto",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_result(
        $stmt,
        $nuevoId,
        $nombreRegistrado,
        $precioRegistrado,
        $stockRegistrado,
        $imagenRegistrada,
        $categoriaRegistrada
    );

    if (!mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se recibió el producto registrado",
            "error" => "db error"
        ];
    }

    $producto = [
        "id" => (int) $nuevoId,
        "nombre" => $nombreRegistrado,
        "precio" => (float) $precioRegistrado,
        "stock" => (int) $stockRegistrado,
        "nombre_imagen" => $imagenRegistrada,
        "categoria" => $categoriaRegistrada
    ];

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    return [
        "ok" => true,
        "mensaje" => "Producto registrado correctamente",
        "producto" => $producto
    ];
}

function listar_todos($conn){
    $sql = "CALL sp_listar_todos_productos()";

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        return [
            "ok" => false,
            "mensaje" => "No se pudieron consultar los productos",
            "error" => "db error"
        ];
    }

    $productos = [];

    while ($producto = mysqli_fetch_assoc($result)) {
        $producto["id"] = (int)$producto["id"];
        $producto["precio"] = (float)$producto["precio"];
        $producto["stock"] = (int)$producto["stock"];
        
        $productos[] = $producto;
    }

    mysqli_close($conn);

    return [
        "ok" => true,
        "mensaje" => "productos listados correctamente",
        "productos"=> $productos
    ];
}

function listar_disponibles($conn){
    $sql = "CALL sp_listar_productos_disponibles()";

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        return [
            "ok" => false,
            "mensaje" => "No se pudieron consultar los productos disponibles",
            "error" => "db error"
        ];
    }

    $productos = [];

    while ($producto = mysqli_fetch_assoc($result)) {
        $producto["id"] = (int)$producto["id"];
        $producto["precio"] = (float)$producto["precio"];
        $producto["stock"] = (int)$producto["stock"];
        
        $productos[] = $producto;
    }

    mysqli_close($conn);

    return [
        "ok" => true,
        "mensaje" => "productos disponibles listados correctamente",
        "productos"=> $productos
    ];
}

function actualizar_producto($conn, $id, $nombre, $precio, $stock, $nombre_imagen, $categoria){
    $sql = "CALL sp_actualizar_producto(?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
     if (!$stmt) {
        return [
            "ok" => false,
            "mensaje" => "Error al preparar la consulta",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isdiss",
        $id,
        $nombre,
        $precio,
        $stock,
        $nombre_imagen,
        $categoria
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se ha podido actualizar el producto",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_result($stmt, $filasAfectadas);
    if (mysqli_stmt_fetch($stmt) !== true) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se pudo confirmar la actualización",
            "error" => "db error"
        ];
    }

    mysqli_stmt_free_result($stmt);
    if (!mysqli_stmt_next_result($stmt)) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se recibió el producto actualizado",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_result(
        $stmt,
        $idActualizado,
        $nombreActualizado,
        $precioActualizado,
        $stockActualizado,
        $imagenActualizada,
        $categoriaActualizada
    );
    $resultadoProducto = mysqli_stmt_fetch($stmt);

    if ($resultadoProducto === false) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se pudo leer el producto actualizado",
            "error" => "db error"
        ];
    }

    if ($resultadoProducto === null) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se ha encontrado el producto",
            "error" => "no encontrado"
        ];
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    return [
        "ok" => true,
        "mensaje" => "Producto actualizado correctamente",
        "producto" => [
            "id" => (int) $idActualizado,
            "nombre" => $nombreActualizado,
            "precio" => (float) $precioActualizado,
            "stock" => (int) $stockActualizado,
            "nombre_imagen" => $imagenActualizada,
            "categoria" => $categoriaActualizada
        ]
    ];
}

function eliminar_producto($conn, $id){
    $sql = "CALL sp_eliminar_producto(?)";

    $stmt = mysqli_prepare($conn, $sql);
     if (!$stmt) {
        return [
            "ok" => false,
            "mensaje" => "Error al preparar la consulta",
            "error" => "db error"
        ];
    }
    
    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id
    );

    $ejecutado = mysqli_stmt_execute($stmt);
    if (!$ejecutado) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se ha podido eliminar el producto",
            "error" => "db error"
        ];
    }

    mysqli_stmt_bind_result($stmt, $filasAfectadas, $idEliminado);
    $resultado = mysqli_stmt_fetch($stmt);
    if ($resultado !== true) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se pudo confirmar la eliminación",
            "error" => "db error"
        ];
    }

    if ($filasAfectadas > 0) {

        $respuesta = [
            "id" => (int) $idEliminado,
        ];

        $respuesta = [
            "ok" => true,
            "mensaje" => "Producto eliminado correctamente",
            "respuesta" => $respuesta
        ];

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        return $respuesta;
    }
      
    if ($filasAfectadas === 0) {
        mysqli_stmt_close($stmt);
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se ha encontrado el producto con id",
            "error" => "no encontrado"
        ];
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    return [
        "ok" => false,
        "mensaje" => "No se ha podido eliminar el producto",
        "error" => "db error"
    ];

}

?>