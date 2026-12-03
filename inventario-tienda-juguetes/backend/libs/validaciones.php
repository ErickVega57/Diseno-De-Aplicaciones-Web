<?php

function usuario_es_valido(array $session): bool {
    return isset($session["valido"]) && $session["valido"] === true;
}

function evitar_sql_injection($conn, $cadena){
    return mysqli_real_escape_string($conn, $cadena);
}

function evitar_cross_scripting($cadena){
    return strip_tags($cadena);
}

function tiene_respuesta($result){
    return mysqli_num_rows($result) > 0;
}

function string_es_int($entrada){
    return is_int($entrada)
        || (is_string($entrada) && filter_var($entrada, FILTER_VALIDATE_INT) !== false);
}

function string_es_float($entrada){
    return is_int($entrada)
        || is_float($entrada)
        || (is_string($entrada) && filter_var($entrada, FILTER_VALIDATE_FLOAT) !== false);
}

function nombre_valido($nombre){
    if (!is_string($nombre) || trim($nombre) === "") {
        return false;
    }

    $longitud = preg_match_all('/./us', $nombre);

    return $longitud !== false && $longitud <= 150;
}

function categoria_valida($categoria){
    return normalizar_categoria($categoria) !== null;
}

function normalizar_categoria($categoria){
    if (!is_string($categoria)) {
        return null;
    }

    $categoria = strtr(trim($categoria), [
        "Á" => "A", "É" => "E", "Í" => "I", "Ó" => "O", "Ú" => "U", "Ü" => "U", "Ñ" => "N",
        "á" => "a", "é" => "e", "í" => "i", "ó" => "o", "ú" => "u", "ü" => "u", "ñ" => "n"
    ]);
    $categoria = strtolower(str_replace("_", " ", $categoria));

    $categorias = [
        "construccion" => "Construccion",
        "figuras de accion" => "Figuras de accion",
        "juegos de mesa" => "Juegos de mesa",
        "juguetes educativos" => "Juguetes educativos",
        "manualidades" => "Manualidades",
        "munecas" => "Muñecas",
        "peluches" => "Peluches",
        "primera infancia" => "Primera infancia",
        "vehiculos" => "Vehiculos",
        "juguetes de aire libre" => "Juguetes de aire libre"
    ];

    return $categorias[$categoria] ?? null;
}

function stock_valido($stock){
    return string_es_int($stock) && (int) $stock >= 0;
}

function precio_valido($precio){
    return string_es_float($precio) && is_finite((float) $precio) && (float) $precio >= 0.50;
}

function imagen_valida($imagen){
    if (
        !is_string($imagen)
        || strlen($imagen) > 255
        || basename($imagen) !== $imagen
    ) {
        return false;
    }

    $sufijos = [
        '.png',
        '.jpeg',
        '.jpg',
        '.webp'
    ];

    foreach ($sufijos as $sufijo) {
        if (str_ends_with($imagen, $sufijo)) {
            return true;
        }
    }

    return false;
}

function id_valido($id){
    return string_es_int($id) && (int) $id > 0;
}


?>