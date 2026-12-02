<?php

// acceso a datos 

enum HttpStatus: int {
    case OK = 200;
    case CREATED = 201;
    case REDIRECTION = 300;
    case CLIENT_ERROR = 400;
    case UNAUTHORIZED = 401;
    case FORBIDDEN = 403;
    case NOT_FOUND = 404;
    case METHOD_NOT_ALLOWED = 405;
    case CONFLICT = 409;
    case SERVER_ERROR = 500;
    case SERVICE_UNAVAILABLE = 503;
}


function http_respuesta(HttpStatus $statusCode, array $body) {
    http_response_code($statusCode->value);
    header('Content-Type: application/json; charset=utf-8');

    $json = json_encode($body, JSON_UNESCAPED_UNICODE);

    echo $json !== false ? $json : '{}';
}


function http_respuesta_bad_request($mensaje){
    http_respuesta(HttpStatus::CLIENT_ERROR, ["mensaje" => $mensaje]);
}

function http_respuesta_server_error($mensaje){
    http_respuesta(HttpStatus::SERVER_ERROR, ["mensaje" => $mensaje]);
}

?>