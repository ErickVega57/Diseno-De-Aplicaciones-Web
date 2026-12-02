<?php

require_once(__DIR__ . "/variables.php" );

$conn = mysqli_connect($serividor, $usuario,  $contrasena, $base_de_datos);

if(!$conn){
    die("ERROR: " . mysqli_connect_error());
}

?>