<?php
function obtener_logs($conn){
    $sql = "SELECT
                id,
                producto_id,
                accion,
                nombre_anterior,
                nombre_nuevo,
                precio_anterior,
                precio_nuevo,
                stock_anterior,
                stock_nuevo,
                fecha_evento
            FROM LOGS
            ORDER BY id DESC";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        mysqli_close($conn);
        return [
            "ok" => false,
            "mensaje" => "No se pudieron obtener los logs",
            "error" => "db error"
        ];
    }

    $logs = [];

    while ($log = mysqli_fetch_assoc($result)) {
        $log["id"] = (int) $log["id"];
        $log["producto_id"] = (int) $log["producto_id"];
        $log["precio_anterior"] = $log["precio_anterior"] !== null ? (float) $log["precio_anterior"] : null;
        $log["precio_nuevo"] = $log["precio_nuevo"] !== null ? (float) $log["precio_nuevo"] : null;
        $log["stock_anterior"] = $log["stock_anterior"] !== null ? (int) $log["stock_anterior"] : null;
        $log["stock_nuevo"] = $log["stock_nuevo"] !== null ? (int) $log["stock_nuevo"] : null;

        $logs[] = $log;
    }

    mysqli_close($conn);

    return [
        "ok" => true,
        "mensaje" => "Logs obtenidos correctamente",
        "logs" => $logs
    ];
}

?>