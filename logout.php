<?php
session_start();

// Eliminar todas las variables de sesión
session_unset();

// Destruir la sesión actual
session_destroy();

// Redirigir al usuario de vuelta a la página de login
header("Location: index.php");
exit();
?>