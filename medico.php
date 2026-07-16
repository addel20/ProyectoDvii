<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'medico') { die("Acceso exclusivo para médicos."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

// Uso de JOIN para unir al paciente con sus balances a través de la relación con el médico
$idMedico = null;

// Obtener el id_medico del médico actual
$sqlObtenerMedico = "SELECT id_medico FROM medicos WHERE id_usuario = ?";
$stmtM = $conn->prepare($sqlObtenerMedico);
$stmtM->bind_param("i", $_SESSION['id_usuario']);
$stmtM->execute();
$resM = $stmtM->get_result();
if ($resM->num_rows > 0) {
    $idMedico = $resM->fetch_assoc()['id_medico'];
}
$stmtM->close();

if (!$idMedico) {
    echo "<p>No se encontró información del médico en el sistema.</p>";
    $resultado = null;
} else {
    // Consultar pacientes asignados al médico actual
    $sql = "SELECT p.id_paciente, u.nombre_completo, b.fecha_tratamiento, b.total_balance_final 
            FROM paciente_medico pm
            JOIN pacientes p ON pm.id_paciente = p.id_paciente
            JOIN usuarios u ON p.id_usuario = u.id_usuario
            LEFT JOIN balance_hidrico b ON p.id_paciente = b.id_paciente
            WHERE pm.id_medico = ? AND pm.activo = 1
            ORDER BY b.fecha_tratamiento DESC LIMIT 20";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idMedico);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $stmt->close();
}
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<h3 class="seccion-titulo">Visor Médico: Últimos Balances Hídricos Registrados</h3>
<table>
    <thead><tr><th>Paciente</th><th>Fecha del Control</th><th>Balance Final (ml)</th></tr></thead>
    <tbody>
        <?php if ($resultado && $resultado->num_rows > 0): ?>
            <?php while($fila = $resultado->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $fila['nombre_completo']; ?></td>
                    <td><?php echo ($fila['fecha_tratamiento']) ? date('d/m/Y', strtotime($fila['fecha_tratamiento'])) : 'N/A'; ?></td>
                    <td style="font-weight:bold; color: <?php echo ($fila['total_balance_final'] !== null && $fila['total_balance_final'] < 0) ? 'green' : 'red'; ?>">
                        <?php echo ($fila['total_balance_final'] !== null) ? $fila['total_balance_final'] : 'Sin registros'; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="3">No hay balances registrados para sus pacientes.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>