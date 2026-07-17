<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'paciente') { die("Acceso denegado."); }

$id_usuario = $_SESSION['id_usuario'];
$fecha_inicio = isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : date('Y-m-d', strtotime('-7 days'));
$fecha_fin = isset($_POST['fecha_fin']) ? $_POST['fecha_fin'] : date('Y-m-d');

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

// Buscar id_paciente
$sqlP = "SELECT id_paciente FROM pacientes WHERE id_usuario = ?";
$stmtP = $conn->prepare($sqlP);
$stmtP->bind_param("i", $id_usuario);
$stmtP->execute();
$id_paciente = $stmtP->get_result()->fetch_assoc()['id_paciente'];
$stmtP->close();

// Extraer datos de diálisis en el rango de fechas
$fechas = []; $infusiones = []; $drenajes = [];
$sqlAnalitica = "SELECT fecha_tratamiento, total_infusion, total_drenaje FROM balance_hidrico WHERE id_paciente = ? AND fecha_tratamiento BETWEEN ? AND ? ORDER BY fecha_tratamiento ASC";
$stmtA = $conn->prepare($sqlAnalitica);
$stmtA->bind_param("iss", $id_paciente, $fecha_inicio, $fecha_fin);
$stmtA->execute();
$resA = $stmtA->get_result();

while ($fila = $resA->fetch_assoc()) {
    $fechas[] = date('d/m', strtotime($fila['fecha_tratamiento']));
    $infusiones[] = $fila['total_infusion'];
    $drenajes[] = $fila['total_drenaje'];
}
$stmtA->close();
$dbObj->cerrar();
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<h3 class="seccion-titulo">Analítica de Fluidos (Diálisis)</h3>

<form method="POST" style="background:#e9ecef; padding:15px; border-radius:5px; margin-bottom:20px; display:flex; gap:15px; align-items:flex-end;">
    <div><label>Fecha Inicio:</label><br><input type="date" name="fecha_inicio" class="input-tabla" value="<?php echo $fecha_inicio; ?>"></div>
    <div><label>Fecha Fin:</label><br><input type="date" name="fecha_fin" class="input-tabla" value="<?php echo $fecha_fin; ?>"></div>
    <button type="submit" class="btn-guardar" style="width:auto; padding:8px 15px;">Filtrar</button>
</form>

<div style="width: 100%; max-width: 800px; margin: auto;">
    <canvas id="graficoBalance"></canvas>
</div>

<script>
const ctx = document.getElementById('graficoBalance').getContext('2d');
new Chart(ctx, {
    type: 'bar', // la que usaremos
    data: {
        labels: <?php echo json_encode($fechas); ?>, // Fechas dinámicas desde PHP
        datasets: [
            { label: 'Total Infusión (ml)', data: <?php echo json_encode($infusiones); ?>, backgroundColor: '#17a2b8' },
            { label: 'Total Drenaje (ml)', data: <?php echo json_encode($drenajes); ?>, backgroundColor: '#dc3545' }
        ]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true } } }
});
</script>

<?php include 'includes/footer.php'; ?>