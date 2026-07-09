<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'medico') { die("Acceso exclusivo para médicos."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

// Uso de JOIN para unir al paciente con sus balances
$sql = "SELECT p.nombre_paciente, b.fecha_tratamiento, b.total_balance_final 
        FROM balance_hidrico b 
        JOIN paciente p ON b.id_paciente = p.id_paciente 
        ORDER BY b.fecha_tratamiento DESC LIMIT 20";
$resultado = $conn->query($sql);
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<h3 class="seccion-titulo">Visor Médico: Últimos Balances Hídricos Registrados</h3>
<table>
    <thead><tr><th>Paciente</th><th>Fecha del Control</th><th>Balance Final (ml)</th></tr></thead>
    <tbody>
        <?php while($fila = $resultado->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($fila['nombre_paciente'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo date('d/m/Y', strtotime($fila['fecha_tratamiento'])); ?></td>
                <td style="font-weight:bold; color: <?php echo ($fila['total_balance_final'] < 0) ? 'green' : 'red'; ?>">
                    <?php echo $fila['total_balance_final']; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>