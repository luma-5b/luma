<?php

$servername = "localhost";
$database = "estudio";
$username = "root";
$password = "";

$conexion = mysqli_connect(
    $servername,
    $username,
    $password,
    $database
);

if (!$conexion) {
    die("Conexión fallida: <br>" . mysqli_connect_error());
}

mysqli_set_charset($conexion, "utf8mb4");

?>