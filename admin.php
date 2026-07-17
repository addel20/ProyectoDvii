<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'admin') { die("Acceso exclusivo para administradores."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();
$sql = "SELECT id_usuario, username, rol FROM usuario_acceso ORDER BY id_usuario ASC";
$resultado = $conn->query($sql);
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<h3 class="seccion-titulo">Gestión de Accesos al Sistema</h3>
<table>
    <thead><tr><th>ID</th><th>Nombre de Usuario</th><th>Rol Asignado</th></tr></thead>
    <tbody>
        <?php while($fila = $resultado->fetch_assoc()): ?>
            <tr>
                <td><?php echo $fila['id_usuario']; ?></td>
                <td><?php echo htmlspecialchars($fila['username'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo strtoupper($fila['rol']); ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>