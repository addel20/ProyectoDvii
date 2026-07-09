<?php
session_start();

// Validación de seguridad: Si no hay una sesión activa, expulsar al login
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}


require_once 'config/conexion.php';
$dbObj = new Conexion();
$conn = $dbObj->getConnection();

$nombre_mostrar = "Usuario";

if ($_SESSION['rol'] === 'paciente') {
    $sql = "SELECT nombre_paciente FROM paciente WHERE id_usuario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['id_usuario']);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $fila = $res->fetch_assoc();
        $nombre_mostrar = $fila['nombre_paciente'];
    }
    $stmt->close();
}
$dbObj->cerrar();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Home Care</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 20px; }
        .dashboard-container { max-width: 800px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #ddd; padding-bottom: 10px; margin-bottom: 20px; }
        .btn-salir { padding: 10px 15px; background-color: #dc3545; color: white; text-decoration: none; border-radius: 4px; font-weight: bold; }
        .btn-salir:hover { background-color: #c82333; }
        .modulos { display: flex; gap: 20px; margin-top: 30px; }
        .modulo-card { flex: 1; padding: 20px; border: 1px solid #ddd; border-radius: 8px; text-align: center; background-color: #f9f9f9; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h2>Bienvenido, <?php echo htmlspecialchars($nombre_mostrar); ?></h2>
            <a href="logout.php" class="btn-salir">Cerrar Sesión</a>
        </div>

        <p>Rol en el sistema: <strong><?php echo ucfirst($_SESSION['rol']); ?></strong></p>

        <h3>Módulos de Tratamiento</h3>
        <div class="modulos">
            <div class="modulo-card">
                <h4>Control de Glicemia</h4>
                <p>Registre sus niveles diarios de glucosa en sangre.</p>
                <a href="glicemia.php" style="display:inline-block; padding:10px 15px; background:#007bff; color:white; text-decoration:none; border-radius:4px;">Ingresar</a>
            </div>
            <div class="modulo-card">
                <h4>Diálisis Peritoneal</h4>
                <p>Registre sus recambios y calcule el balance hídrico.</p>
                <button disabled>Ingresar (Próximamente)</button>
            </div>
        </div>
    </div>
</body>
</html>