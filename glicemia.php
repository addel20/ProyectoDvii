<?php
session_start();

// Validar que haya sesión activa y que sea un paciente
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'paciente') {
    header("Location: index.php");
    exit();
}

require_once 'config/conexion.php';

$mensaje = "";
$clase_alerta = "";
$id_usuario = $_SESSION['id_usuario'];
$id_paciente = null;

// Instanciar la conexión
$dbObj = new Conexion();
$conn = $dbObj->getConnection();


$sqlPaciente = "SELECT id_paciente FROM paciente WHERE id_usuario = ?";
$stmtP = $conn->prepare($sqlPaciente);
$stmtP->bind_param("i", $id_usuario);
$stmtP->execute();
$resP = $stmtP->get_result();
if ($resP->num_rows > 0) {
    $id_paciente = $resP->fetch_assoc()['id_paciente'];
}
$stmtP->close();


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_guardar'])) {
    $fecha = trim($_POST['fecha']);
    $hora = trim($_POST['hora']);
    $estado = trim($_POST['estado_medicion']);
    $nivel = (int) $_POST['nivel_glucosa'];
    
    // Lógica
    $diagnostico = "Normal";
    if ($nivel < 70) {
        $diagnostico = "Hipoglucemia";
    } elseif ($nivel >= 100 && $nivel <= 125) {
        $diagnostico = "Prediabetes";
    } elseif ($nivel > 125) {
        $diagnostico = "Hiperglucemia";
    }

    try {
        if (!$id_paciente) {
            throw new Exception("Error crítico: No se identificó al paciente.");
        }
        if (empty($fecha) || empty($hora) || empty($estado) || empty($nivel)) {
            throw new Exception("Todos los campos son obligatorios.");
        }

        // Inserción segura con sentencias preparadas
        $sqlInsert = "INSERT INTO glicemia (id_paciente, fecha, hora, estado_medicion, nivel_glucosa, diagnostico) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->bind_param("isssis", $id_paciente, $fecha, $hora, $estado, $nivel, $diagnostico);
        
        if ($stmtInsert->execute()) {
            $mensaje = "Registro guardado exitosamente. Diagnóstico: " . $diagnostico;
            $clase_alerta = "success";
        } else {
            throw new Exception("Error al guardar el registro en la base de datos.");
        }
        $stmtInsert->close();

    } catch (Exception $e) {
        $mensaje = $e->getMessage();
        $clase_alerta = "danger";
    }
}

//Consultar el historial de glicemias del paciente
$historial = [];
if ($id_paciente) {
    $sqlHist = "SELECT fecha, hora, estado_medicion, nivel_glucosa, diagnostico FROM glicemia WHERE id_paciente = ? ORDER BY fecha DESC, hora DESC";
    $stmtH = $conn->prepare($sqlHist);
    $stmtH->bind_param("i", $id_paciente);
    $stmtH->execute();
    $resH = $stmtH->get_result();
    
    while ($fila = $resH->fetch_assoc()) {
        $historial[] = $fila; // Llenamos un arreglo con los resultados
    }
    $stmtH->close();
}

$dbObj->cerrar();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Glicemia - Home Care</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        .modulo-container { max-width: 900px; margin: 20px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .formulario-en-linea { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 30px; background: #f9f9f9; padding: 15px; border-radius: 6px; border: 1px solid #ddd; }
        .formulario-en-linea .grupo-campo { flex: 1; min-width: 150px; margin-bottom: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 12px; text-align: center; }
        th { background-color: #007bff; color: white; }
        .btn-volver { display: inline-block; margin-bottom: 15px; padding: 8px 12px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; }
        .diagnostico-alerta { font-weight: bold; }
        .color-hipo { color: #dc3545; }
        .color-normal { color: #28a745; }
        .color-pre { color: #ffc107; }
        .color-hiper { color: #fd7e14; }
    </style>
</head>
<body style="display: block;">

    <div class="modulo-container">
        <a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
        <h2>Módulo de Control de Glicemia</h2>
        <p>Registre su medición actual de glucosa.</p>

        <?php if (!empty($mensaje)): ?>
            <div class="alerta <?php echo $clase_alerta; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <form action="glicemia.php" method="POST" class="formulario-en-linea">
            <div class="grupo-campo">
                <label>Fecha:</label>
                <input type="date" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="grupo-campo">
                <label>Hora:</label>
                <input type="time" name="hora" value="<?php echo date('H:i'); ?>" required>
            </div>
            <div class="grupo-campo">
                <label>Estado Medición:</label>
                <select name="estado_medicion" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="En ayunas">En ayunas</option>
                    <option value="Antes de comer">Antes de comer</option>
                    <option value="2 horas después de comer">2 horas después de comer</option>
                    <option value="Antes de dormir">Antes de dormir</option>
                </select>
            </div>
            <div class="grupo-campo">
                <label>Nivel (mg/dL):</label>
                <input type="number" name="nivel_glucosa" placeholder="Ej: 95" required>
            </div>
            <div class="grupo-campo" style="display: flex; align-items: flex-end;">
                <button type="submit" name="btn_guardar" class="btn-guardar">Guardar</button>
            </div>
        </form>

        <h3>Historial de Registros</h3>
        <?php if (count($historial) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Estado</th>
                        <th>Nivel (mg/dL)</th>
                        <th>Diagnóstico</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial as $fila): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($fila['fecha'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($fila['hora'])); ?></td>
                            <td><?php echo $fila['estado_medicion']; ?></td>
                            <td><?php echo $fila['nivel_glucosa']; ?></td>
                            <?php
                                // Asignar color según diagnóstico
                                $claseColor = "";
                                if ($fila['diagnostico'] == "Hipoglucemia") $claseColor = "color-hipo";
                                if ($fila['diagnostico'] == "Normal") $claseColor = "color-normal";
                                if ($fila['diagnostico'] == "Prediabetes") $claseColor = "color-pre";
                                if ($fila['diagnostico'] == "Hiperglucemia") $claseColor = "color-hiper";
                            ?>
                            <td class="diagnostico-alerta <?php echo $claseColor; ?>">
                                <?php echo $fila['diagnostico']; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: #666;">No hay registros de glicemia almacenados aún.</p>
        <?php endif; ?>

    </div>
</body>
</html>