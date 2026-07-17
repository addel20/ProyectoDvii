<?php
session_start();

// Si el usuario ya tiene una sesión activa, lo mandamos directo al dashboard
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

require_once 'config/conexion.php';

$mensaje = "";
$clase_alerta = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    try {
        if (empty($username) || empty($password)) {
            throw new Exception("Por favor, ingrese su usuario y contraseña.");
        }

        $dbObj = new Conexion();
        $conn = $dbObj->getConnection();

        // Buscamos al usuario usando sentencias preparadas
        $sql = "SELECT id_usuario, password, rol FROM usuario_acceso WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $resultado = $stmt->get_result();

        
        if ($resultado->num_rows === 1) {
            $fila = $resultado->fetch_assoc();
            
            // password_verify compara el texto plano con el hash guardado en la BD
            if (password_verify($password, $fila['password'])) {
                
                
                $_SESSION['id_usuario'] = $fila['id_usuario'];
                $_SESSION['username'] = $username;
                $_SESSION['rol'] = $fila['rol'];

                
                header("Location: dashboard.php");
                exit();
            } else {
                throw new Exception("Contraseña incorrecta.");
            }
        } else {
            throw new Exception("El usuario no existe en el sistema.");
        }

        $stmt->close();
        $dbObj->cerrar();

    } catch (Exception $e) {
        $mensaje = $e->getMessage();
        $clase_alerta = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Home Care - Iniciar Sesión</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor-formulario">
        <h2>Ingreso al Sistema</h2>
        <p>Monitoreo Home Care</p>

        <?php if (!empty($mensaje)): ?>
            <div class="alerta <?php echo $clase_alerta; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST">
            <div class="grupo-campo">
                <label for="username">Usuario:</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="grupo-campo">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn-guardar">Ingresar</button>
        </form>

        <p class="enlace-pie">¿No tiene una cuenta? <a href="registro.php">Regístrese aquí</a></p>
    </div>
</body>
</html>