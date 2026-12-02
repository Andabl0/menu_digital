<?php

$host = "localhost";
$user = "root";
$pass = "irving2023";
$db = "andablotacos";

//Connecion para la base de datos

try{
    $conn = new mysqli($host,$user,$pass,$db);
    $conn->set_charset("utf8mb4");
}catch (mysqli_sql_exception $e){
    die("Error de conexion a la base de datos");
}



// 2. Conexión PDO con try-catch (para el CRUD y consultas seguras)
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $opciones);
} catch (PDOException $e) {
    die("Error de conexión PDO con la base de datos.");
}
?>