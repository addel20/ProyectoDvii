<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'admin') { die("Acceso exclusivo para administradores."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

$mensaje = "";
$clase_alerta = "";
$accion = isset($_GET['accion']) ? $_GET['accion'] : '';
$id_paciente = isset($_GET['id_paciente']) ? intval($_GET['id_paciente']) : 0;

// Procesar reasignación
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reasignar'])) {
    try {
        $id_paciente = intval($_POST['id_paciente']);
        $id_medico_nuevo = intval($_POST['id_medico_nuevo']);
        $notas = trim($_POST['notas']);

        if ($id_paciente <= 0 || $id_medico_nuevo <= 0) {
            throw new Exception("Debe seleccionar un paciente y un médico válidos.");
        }

        // Verificar que el paciente existe
        $sqlCheckPaciente = "SELECT id_paciente FROM pacientes WHERE id_paciente = ?";
        $stmtCheck = $conn->prepare($sqlCheckPaciente);
        $stmtCheck->bind_param("i", $id_paciente);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows === 0) {
            throw new Exception("El paciente no existe.");
        }
        $stmtCheck->close();

        // Verificar que el médico existe
        $sqlCheckMedico = "SELECT id_medico FROM medicos WHERE id_medico = ?";
        $stmtCheckMed = $conn->prepare($sqlCheckMedico);
        $stmtCheckMed->bind_param("i", $id_medico_nuevo);
        $stmtCheckMed->execute();
        $stmtCheckMed->store_result();

        if ($stmtCheckMed->num_rows === 0) {
            throw new Exception("El médico no existe.");
        }
        $stmtCheckMed->close();

        $conn->begin_transaction();

        // Desactivar relaciones previas activas del paciente
        $sqlDesactivar = "UPDATE paciente_medico SET activo = 0 WHERE id_paciente = ? AND activo = 1";
        $stmtDesactivar = $conn->prepare($sqlDesactivar);
        $stmtDesactivar->bind_param("i", $id_paciente);
        $stmtDesactivar->execute();
        $stmtDesactivar->close();

        // Crear o activar la nueva relación
        $sqlReasignar = "
            INSERT INTO paciente_medico (id_paciente, id_medico, activo, notas_asignacion) 
            VALUES (?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE 
            activo = 1, 
            notas_asignacion = ?,
            fecha_asignacion = CURRENT_TIMESTAMP
        ";
        $stmtReasignar = $conn->prepare($sqlReasignar);
        if (!$stmtReasignar) {
            throw new Exception("Error en la preparación: " . $conn->error);
        }

        $stmtReasignar->bind_param("iiss", $id_paciente, $id_medico_nuevo, $notas, $notas);
        
        if (!$stmtReasignar->execute()) {
            throw new Exception("Error al reasignar: " . $stmtReasignar->error);
        }

        $stmtReasignar->close();
        $conn->commit();

        $mensaje = "¡Paciente reasignado exitosamente al nuevo médico!";
        $clase_alerta = "success";
        
        // Limpiar variables
        $_POST = array();
        $id_paciente = 0;

    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error: " . $e->getMessage();
        $clase_alerta = "error";
    }
}

// Obtener lista de pacientes
$sqlPacientes = "
    SELECT p.id_paciente, u.nombre_completo, 
           GROUP_CONCAT(DISTINCT CONCAT(um.nombre_completo, ' (', m.especialidad, ')') SEPARATOR ', ') as medicos_asignados
    FROM pacientes p
    JOIN usuarios u ON p.id_usuario = u.id_usuario
    LEFT JOIN paciente_medico pm ON p.id_paciente = pm.id_paciente AND pm.activo = 1
    LEFT JOIN medicos m ON pm.id_medico = m.id_medico
    LEFT JOIN usuarios um ON m.id_usuario = um.id_usuario
    GROUP BY p.id_paciente, u.nombre_completo
    ORDER BY u.nombre_completo ASC
";

$resultadoPacientes = $conn->query($sqlPacientes);

// Obtener lista de médicos disponibles
$sqlMedicos = "
    SELECT m.id_medico, CONCAT(u.nombre_completo, ' - ', m.especialidad, ' (Coleg: ', m.numero_colegiatura, ')') as info_medico,
           COUNT(pm.id_paciente) as cantidad_pacientes
    FROM medicos m
    JOIN usuarios u ON m.id_usuario = u.id_usuario
    LEFT JOIN paciente_medico pm ON m.id_medico = pm.id_medico AND pm.activo = 1
    GROUP BY m.id_medico, u.nombre_completo, m.especialidad, m.numero_colegiatura
    ORDER BY cantidad_pacientes ASC, u.nombre_completo ASC
";

$resultadoMedicos = $conn->query($sqlMedicos);
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<a href="admin.php" class="btn-volver">← Volver a Gestión</a>

<h3 class="seccion-titulo">Reasignar Pacientes a Médicos</h3>

<?php if (!empty($mensaje)): ?>
    <div class="alerta alerta-<?php echo $clase_alerta; ?>">
        <?php echo $mensaje; ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
    <!-- Formulario de reasignación -->
    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">
        <h4>Reasignar Paciente</h4>
        <form method="POST" style="display: flex; flex-direction: column; gap: 15px;">
            <div>
                <label for="id_paciente">Seleccionar Paciente *</label>
                <select id="id_paciente" name="id_paciente" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">-- Seleccione un paciente --</option>
                    <?php if ($resultadoPacientes && $resultadoPacientes->num_rows > 0): ?>
                        <?php $resultadoPacientes->data_seek(0); ?>
                        <?php while($paciente = $resultadoPacientes->fetch_assoc()): ?>
                            <option value="<?php echo $paciente['id_paciente']; ?>">
                                <?php echo htmlspecialchars($paciente['nombre_completo']); ?>
                                <?php if (!empty($paciente['medicos_asignados'])): ?>
                                    (Actual: <?php echo htmlspecialchars($paciente['medicos_asignados']); ?>)
                                <?php else: ?>
                                    (Sin asignar)
                                <?php endif; ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <label for="id_medico_nuevo">Asignar a Médico *</label>
                <select id="id_medico_nuevo" name="id_medico_nuevo" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">-- Seleccione un médico --</option>
                    <?php if ($resultadoMedicos && $resultadoMedicos->num_rows > 0): ?>
                        <?php $resultadoMedicos->data_seek(0); ?>
                        <?php while($medico = $resultadoMedicos->fetch_assoc()): ?>
                            <option value="<?php echo $medico['id_medico']; ?>">
                                <?php echo htmlspecialchars($medico['info_medico']); ?> - Pacientes: <?php echo $medico['cantidad_pacientes']; ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <label for="notas">Notas de la Reasignación</label>
                <textarea id="notas" name="notas" rows="3" placeholder="Motivo o notas sobre la reasignación..." style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box;"></textarea>
            </div>

            <button type="submit" name="reasignar" class="btn-crear" style="background: #17a2b8; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
                Reasignar Paciente
            </button>
        </form>
    </div>

    <!-- Historial de asignaciones -->
    <div>
        <h4>Resumen de Pacientes y Médicos</h4>
        <?php if ($resultadoPacientes && $resultadoPacientes->num_rows > 0): ?>
            <div style="max-height: 500px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.85em;">
                    <thead>
                        <tr style="background: #007bff; color: white; position: sticky; top: 0;">
                            <th style="padding: 10px; text-align: left;">Paciente</th>
                            <th style="padding: 10px; text-align: left;">Médico Asignado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $resultadoPacientes->data_seek(0); ?>
                        <?php while($paciente = $resultadoPacientes->fetch_assoc()): ?>
                            <tr style="border-bottom: 1px solid #ddd; background: #fff;">
                                <td style="padding: 10px;"><strong><?php echo htmlspecialchars($paciente['nombre_completo']); ?></strong></td>
                                <td style="padding: 10px;">
                                    <?php if (!empty($paciente['medicos_asignados'])): ?>
                                        <span style="background: #d4edda; padding: 4px 8px; border-radius: 3px; color: #155724;">
                                            <?php echo htmlspecialchars($paciente['medicos_asignados']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="background: #fff3cd; padding: 4px 8px; border-radius: 3px; color: #856404;">
                                            Sin asignar
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #999;">No hay pacientes registrados.</p>
        <?php endif; ?>
    </div>
</div>

<style>
    select, textarea {
        font-family: Arial, sans-serif;
    }

    .alerta {
        padding: 12px;
        border-radius: 4px;
        margin-bottom: 20px;
    }

    .alerta-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }

    .alerta-error {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }

    .btn-volver {
        display: inline-block;
        padding: 8px 15px;
        background: #6c757d;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        margin-bottom: 20px;
        margin-right: 10px;
        font-weight: bold;
    }

    .btn-volver:hover {
        background: #5a6268;
    }
</style>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>
