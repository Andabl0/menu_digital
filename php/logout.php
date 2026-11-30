<?php
// Iniciar sesión para poder destruirla
session_start();

// Vaciar todas las variables de sesión
$_SESSION = array();

// Destruir la sesión en el servidor
session_destroy();

// Redirigir al inicio o login
header("Location: login.php");
exit();
?>
