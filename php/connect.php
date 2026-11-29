<?php

$host = "localhost";
$user = "root";
$pass = "irving2023";
$db = "andablotacos";

//Connecion para la base de datos
$conn = new mysqli($host,$user,$pass,$db);

if($conn->connect_error){
    die ("Error, Conexion fallida").$conn->connect_error;
}

$conn->set_charset("utf8mb4");

?>