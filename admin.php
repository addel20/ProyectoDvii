<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'admin') { die("Acceso exclusivo para administradores."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();
$sql = "SELECT id_usuario, username, nombre_completo, rol FROM usuarios ORDER BY id_usuario ASC";
$resultado = $conn->query($sql);
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<h3 class="seccion-titulo">Gestión de Accesos al Sistema</h3>
<table>
    <thead><tr><th>ID</th><th>Nombre de Usuario</th><th>Nombre Completo</th><th>Rol Asignado</th></tr></thead>
    <tbody>
        <?php while($fila = $resultado->fetch_assoc()): ?>
            <tr>
                <td><?php echo $fila['id_usuario']; ?></td>
                <td><?php echo $fila['username']; ?></td>
                <td><?php echo $fila['nombre_completo']; ?></td>
                <td><?php echo strtoupper($fila['rol']); ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>