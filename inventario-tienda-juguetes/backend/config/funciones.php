<?php

function limpiar(string $valor): string {
    $valor_limpio = preg_replace('/[^a-zA-Z0-9-_.@ ]/', '', $valor);
    return isset($valor_limpio) ? $valor_limpio : "";
}

function getVariables($url): array {
    if (!is_string($url)) {
        return [];
    }

    $url = preg_replace('/\/$/', '', $url);
    if ($url === "") {
        return [];
    }

    $variables = explode("/", $url);
    $cantVariables = count($variables);

    for ($c = 0; $c < $cantVariables; $c++) {
        $variable_limpia = limpiar($variables[$c]);
        if ($variable_limpia !== $variables[$c]) {
            return [];
        }

        $variables[$c] = $variable_limpia;
    }

    return $variables;
}

?>
