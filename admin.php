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
<h3 class="seccion-titulo">Panel de Administración</h3>

<!-- Tarjetas de módulos de gestión -->
<div class="modulos" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px;">
    <div class="modulo-card" style="background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center;">
        <h4 style="color: #28a745; margin-top: 0;">➕ Crear Médicos</h4>
        <p style="color: #666; margin: 10px 0;">Registrar nuevos médicos con especialidad, colegiatura y clínica</p>
        <a href="crear_medico.php" style="display: inline-block; padding: 10px 20px; background: #28a745; color: white; border-radius: 4px; text-decoration: none; font-weight: bold;">Gestionar Médicos</a>
    </div>

    <div class="modulo-card" style="background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center;">
        <h4 style="color: #17a2b8; margin-top: 0;">🔄 Reasignar Pacientes</h4>
        <p style="color: #666; margin: 10px 0;">Reasignar pacientes entre médicos desde la interfaz</p>
        <a href="asignar_paciente.php" style="display: inline-block; padding: 10px 20px; background: #17a2b8; color: white; border-radius: 4px; text-decoration: none; font-weight: bold;">Gestionar Asignaciones</a>
    </div>

    <div class="modulo-card" style="background: #fff; padding: 20px; border-radius: 8px; border: 1px solid #ddd; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center;">
        <h4 style="color: #ffc107; margin-top: 0;">👥 Cambiar Roles</h4>
        <p style="color: #666; margin: 10px 0;">Cambiar el rol de usuarios registrados (paciente, médico, admin)</p>
        <a href="cambiar_rol.php" style="display: inline-block; padding: 10px 20px; background: #ffc107; color: #333; border-radius: 4px; text-decoration: none; font-weight: bold;">Gestionar Roles</a>
    </div>
</div>

<!-- Tabla de usuarios -->
<h4 id="usuarios" style="margin-top: 50px;">Accesos al Sistema</h4>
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

<style>
    .modulo-card {
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .modulo-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
</style>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>