<?php
//manejo de sesiones y contro de acceso
session_start();


if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'paciente') {
    header("Location: index.php");
    exit();
}

require_once 'config/conexion.php';

$mensaje = "";
$clase_alerta = "";
$id_usuario = $_SESSION['id_usuario'];
$id_paciente = null;

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

// Obtener el ID del paciente actual
$sqlP = "SELECT id_paciente FROM pacientes WHERE id_usuario = ?";
$stmtP = $conn->prepare($sqlP);
$stmtP->bind_param("i", $id_usuario);
$stmtP->execute();
$resP = $stmtP->get_result();
if ($resP->num_rows > 0) {
    $id_paciente = $resP->fetch_assoc()['id_paciente'];
}
$stmtP->close();


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_guardar_dialisis'])) {
    
    // Recibir datos 
    $fecha = trim($_POST['fecha']);
    $sistema = trim($_POST['tipo_sistemadp']);
    $presion = trim($_POST['presion_arterial']);
    $pulso = !empty($_POST['pulso']) ? (int)$_POST['pulso'] : null;

    $presion_sistolica = null;
    $presion_diastolica = null;
    if (!empty($presion)) {
        if (preg_match('/^\s*(\d{2,3})\s*\/\s*(\d{2,3})\s*$/', $presion, $matches)) {
            $presion_sistolica = (int)$matches[1];
            $presion_diastolica = (int)$matches[2];
        }
    }

    //Recibir los arreglos de los 4 recambios 
    $concentraciones = $_POST['concentracion']; 
    $drenajes = $_POST['drenaje'];             
    $cualidades = $_POST['cualidad'];           

    try {
        if (!$id_paciente) throw new Exception("Error de identificación del paciente.");
        
        // Validar que se hayan enviado exactamente 4 recambios
        if (count($concentraciones) !== 4 || count($drenajes) !== 4) {
            throw new Exception("Debe completar los 4 recambios diarios obligatorios.");
        }

        
        $total_infusion = 2000 * 4; // 4 recambios de 2000ml siempre
        $total_drenaje = 0;
        
        for ($i = 0; $i < 4; $i++) {
            $total_drenaje += (int)$drenajes[$i];
        }
        $total_balance_final = $total_infusion - $total_drenaje;

        //trasnsaccion para guardar, todo de guarda o nada
        $conn->begin_transaction();

        
        $sqlBalance = "INSERT INTO balance_hidrico (id_paciente, fecha_tratamiento, tipo_sistemadp, presion_arterial_sistolica, presion_arterial_diastolica, pulso, total_infusion, total_drenaje, total_balance_final) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmtBalance = $conn->prepare($sqlBalance);
        $stmtBalance->bind_param("issiiiiii", $id_paciente, $fecha, $sistema, $presion_sistolica, $presion_diastolica, $pulso, $total_infusion, $total_drenaje, $total_balance_final);
        
        if (!$stmtBalance->execute()) {
            throw new Exception("Error al guardar la cabecera del balance.");
        }
        
        $id_balance_generado = $conn->insert_id;
        $stmtBalance->close();

        $sqlRecambio = "INSERT INTO recambios (id_balance, numero_recambio, concentracion, infusion, drenaje, cualidad, balance) VALUES (?, ?, ?, 2000, ?, ?, ?)";
        $stmtRecambio = $conn->prepare($sqlRecambio);

        for ($i = 0; $i < 4; $i++) {
            $num_recambio = $i + 1;
            $conc = $concentraciones[$i];
            $dren = (int)$drenajes[$i];
            $cual = $cualidades[$i];
            $bal_individual = 2000 - $dren;

            $stmtRecambio->bind_param("iisisi", $id_balance_generado, $num_recambio, $conc, $dren, $cual, $bal_individual);
            
            if (!$stmtRecambio->execute()) {
                throw new Exception("Error al guardar el recambio número " . $num_recambio);
            }
        }
        $stmtRecambio->close();

        //confirmamos la transacción
        $conn->commit();
        $mensaje = "¡Balance diario registrado con éxito! Su balance final es de: " . $total_balance_final . " ml.";
        $clase_alerta = "success";

    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = $e->getMessage();
        $clase_alerta = "danger";
    }
}

$historialBalances = [];
if ($id_paciente) {
    $sqlHist = "SELECT fecha_tratamiento, tipo_sistemadp, total_infusion, total_drenaje, total_balance_final FROM balance_hidrico WHERE id_paciente = ? ORDER BY fecha_tratamiento DESC";
    $stmtH = $conn->prepare($sqlHist);
    $stmtH->bind_param("i", $id_paciente);
    $stmtH->execute();
    $resH = $stmtH->get_result();
    while ($fila = $resH->fetch_assoc()) {
        $historialBalances[] = $fila;
    }
    $stmtH->close();
}
$dbObj->cerrar();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diálisis Peritoneal - Home Care</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body style="display: block;">

    <div class="modulo-container">
        <a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
        <h2>Módulo de Diálisis Peritoneal</h2>
        <p>Complete su balance hídrico diario ingresando los 4 recambios obligatorios.</p>
        <div style="text-align: right; margin-bottom: 20px;">
            <a href="grafico_dialisis.php" style="display:inline-block; padding:10px 15px; background:#ffc107; color:black; font-weight:bold; text-decoration:none; border-radius:4px;">📊 Ver Gráfico de Balances</a>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div class="alerta <?php echo $clase_alerta; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <form action="dialisis.php" method="POST">
            
            <h4 class="seccion-titulo">1. Datos Generales del Día</h4>
            <div class="cabecera-grid">
                <div>
                    <label>Fecha de Tratamiento:</label>
                    <input type="date" name="fecha" class="input-tabla" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div>
                    <label>Sistema DP:</label>
                    <select name="tipo_sistemadp" class="input-tabla" required>
                        <option value="Baxter">Baxter</option>
                        <option value="Fresenius Medical Care">Fresenius Medical Care</option>
                    </select>
                </div>
                <div>
                    <label>Presión Arterial (Opcional):</label>
                    <input type="text" name="presion_arterial" class="input-tabla" placeholder="Ej: 120/80">
                </div>
                <div>
                    <label>Pulso (Opcional):</label>
                    <input type="number" name="pulso" class="input-tabla" placeholder="Lpm">
                </div>
            </div>

            <h4 class="seccion-titulo">2. Registro de Recambios</h4>
            <table class="tabla-recambios">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Concentración</th>
                        <th>Infusión (ml)</th>
                        <th>Drenaje (ml)</th>
                        <th>Cualidad del Líquido</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for($i = 1; $i <= 4; $i++): ?>
                    <tr>
                        <td><strong><?php echo $i; ?></strong></td>
                        <td>
                            <select name="concentracion[]" class="input-tabla" required>
                                <option value="1.5%">Amarillo (1.5%)</option>
                                <option value="2.5%">Verde (2.5%)</option>
                                <option value="4.25%">Rojo (4.25%)</option>
                                <option value="7.5%">Extraneal (7.5%)</option>
                            </select>
                        </td>
                        <td>
                            <input type="number" value="2000" class="input-tabla" readonly style="background:#e9ecef;">
                        </td>
                        <td>
                            <input type="number" name="drenaje[]" class="input-tabla" placeholder="Ej: 2200" required>
                        </td>
                        <td>
                            <select name="cualidad[]" class="input-tabla" required>
                                <option value="Claro">Claro</option>
                                <option value="Turbio">Turbio</option>
                                <option value="Sanguinolento">Sanguinolento</option>
                            </select>
                        </td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>

            <button type="submit" name="btn_guardar_dialisis" class="btn-guardar" style="background:#17a2b8;">Guardar Balance Diario</button>
        </form>

        <h4 class="seccion-titulo" style="margin-top: 40px;">Historial de Tratamientos</h4>
        <?php if (count($historialBalances) > 0): ?>
            <table class="tabla-recambios" style="margin-top: 0;">
                <thead style="background:#343a40;">
                    <tr>
                        <th style="background:#343a40;">Fecha</th>
                        <th style="background:#343a40;">Sistema</th>
                        <th style="background:#343a40;">Total Infusión</th>
                        <th style="background:#343a40;">Total Drenaje</th>
                        <th style="background:#343a40;">Balance Neto</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historialBalances as $balance): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($balance['fecha_tratamiento'])); ?></td>
                            <td><?php echo $balance['tipo_sistemadp']; ?></td>
                            <td><?php echo $balance['total_infusion']; ?> ml</td>
                            <td><?php echo $balance['total_drenaje']; ?> ml</td>
                            <?php 
                                // Pintar el balance
                                $colorBal = ($balance['total_balance_final'] < 0) ? "#28a745" : "#dc3545"; 
                            ?>
                            <td style="font-weight:bold; color:<?php echo $colorBal; ?>;">
                                <?php echo $balance['total_balance_final']; ?> ml
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: #666;">No hay balances registrados aún.</p>
        <?php endif; ?>

    </div>
</body>
</html>