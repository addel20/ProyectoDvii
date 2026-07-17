<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'admin') { die("Acceso exclusivo para administradores."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

$mensaje = "";
$clase_alerta = "";

// Procesar formulario de creación de médico
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['crear_medico'])) {
    try {
        $nombre = trim($_POST['nombre']);
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $email = trim($_POST['email']);
        $telefono = trim($_POST['telefono']);
        $especialidad = trim($_POST['especialidad']);
        $colegiatura = trim($_POST['colegiatura']);
        $clinica = trim($_POST['clinica']);

        // Validaciones
        if (empty($nombre) || empty($username) || empty($password) || empty($especialidad) || empty($colegiatura)) {
            throw new Exception("Todos los campos marcados con * son obligatorios.");
        }

        // Validar que el username no exista
        $sqlCheck = "SELECT id_usuario FROM usuarios WHERE username = ?";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->bind_param("s", $username);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            throw new Exception("El nombre de usuario ya se encuentra registrado.");
        }
        $stmtCheck->close();

        // Validar email único si se proporciona
        if (!empty($email)) {
            $sqlCheckEmail = "SELECT id_usuario FROM usuarios WHERE email = ?";
            $stmtCheckEmail = $conn->prepare($sqlCheckEmail);
            $stmtCheckEmail->bind_param("s", $email);
            $stmtCheckEmail->execute();
            $stmtCheckEmail->store_result();

            if ($stmtCheckEmail->num_rows > 0) {
                throw new Exception("El email ya está registrado.");
            }
            $stmtCheckEmail->close();
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $rol = 'medico';

        // Iniciar transacción
        $conn->begin_transaction();

        // Crear usuario
        $sqlUser = "INSERT INTO usuarios (username, password, nombre_completo, email, telefono, rol) VALUES (?, ?, ?, ?, ?, ?)";
        $stmtUser = $conn->prepare($sqlUser);
        if (!$stmtUser) {
            throw new Exception("Error en la preparación: " . $conn->error);
        }
        
        $stmtUser->bind_param("ssssss", $username, $passwordHash, $nombre, $email, $telefono, $rol);
        
        if (!$stmtUser->execute()) {
            throw new Exception("Error al crear el usuario: " . $stmtUser->error);
        }

        $idUsuario = $conn->insert_id;
        $stmtUser->close();

        // Crear registro de médico
        $sqlMedico = "INSERT INTO medicos (id_usuario, especialidad, numero_colegiatura, clinica) VALUES (?, ?, ?, ?)";
        $stmtMedico = $conn->prepare($sqlMedico);
        if (!$stmtMedico) {
            throw new Exception("Error en la preparación: " . $conn->error);
        }
        
        $stmtMedico->bind_param("isss", $idUsuario, $especialidad, $colegiatura, $clinica);
        
        if (!$stmtMedico->execute()) {
            throw new Exception("Error al registrar datos del médico: " . $stmtMedico->error);
        }

        $stmtMedico->close();

        $conn->commit();

        $mensaje = "¡Médico creado exitosamente! ID: " . $idUsuario;
        $clase_alerta = "success";

        // Limpiar formulario
        $_POST = array();

    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error: " . $e->getMessage();
        $clase_alerta = "error";
    }
}

// Obtener lista de médicos
$sqlMedicos = "
    SELECT m.id_medico, u.nombre_completo, m.especialidad, m.numero_colegiatura, 
           m.clinica, COUNT(pm.id_paciente) as cantidad_pacientes
    FROM medicos m
    JOIN usuarios u ON m.id_usuario = u.id_usuario
    LEFT JOIN paciente_medico pm ON m.id_medico = pm.id_medico AND pm.activo = 1
    GROUP BY m.id_medico, u.nombre_completo, m.especialidad, m.numero_colegiatura, m.clinica
    ORDER BY u.nombre_completo ASC
";

$resultadoMedicos = $conn->query($sqlMedicos);
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<a href="admin.php" class="btn-volver">← Volver a Gestión</a>

<h3 class="seccion-titulo">Gestión de Médicos</h3>

<?php if (!empty($mensaje)): ?>
    <div class="alerta alerta-<?php echo $clase_alerta; ?>">
        <?php echo $mensaje; ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
    <!-- Formulario de creación -->
    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">
        <h4>Crear Nuevo Médico</h4>
        <form method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            <div>
                <label for="nombre">Nombre Completo *</label>
                <input type="text" id="nombre" name="nombre" required placeholder="Dr. Juan Pérez">
            </div>

            <div>
                <label for="username">Usuario *</label>
                <input type="text" id="username" name="username" required placeholder="jperez2024">
            </div>

            <div>
                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>

            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="doctor@clinica.com">
            </div>

            <div>
                <label for="telefono">Teléfono</label>
                <input type="text" id="telefono" name="telefono" placeholder="+34 612345678">
            </div>

            <div>
                <label for="especialidad">Especialidad *</label>
                <input type="text" id="especialidad" name="especialidad" required placeholder="Nefrología, Endocrinología, etc.">
            </div>

            <div>
                <label for="colegiatura">Número de Colegiatura *</label>
                <input type="text" id="colegiatura" name="colegiatura" required placeholder="COL-123456">
            </div>

            <div>
                <label for="clinica">Clínica/Hospital</label>
                <input type="text" id="clinica" name="clinica" placeholder="Clínica Central">
            </div>

            <button type="submit" name="crear_medico" class="btn-crear" style="background: #28a745; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
                Crear Médico
            </button>
        </form>
    </div>

    <!-- Listado de médicos -->
    <div>
        <h4>Médicos Registrados</h4>
        <?php if ($resultadoMedicos && $resultadoMedicos->num_rows > 0): ?>
            <table style="width: 100%; border-collapse: collapse; font-size: 0.9em;">
                <thead>
                    <tr style="background: #007bff; color: white;">
                        <th style="padding: 10px; text-align: left;">Nombre</th>
                        <th style="padding: 10px; text-align: left;">Especialidad</th>
                        <th style="padding: 10px; text-align: center;">Pacientes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($medico = $resultadoMedicos->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #ddd; background: #fff;">
                            <td style="padding: 10px;"><strong><?php echo htmlspecialchars($medico['nombre_completo']); ?></strong><br><small style="color: #666;">Coleg: <?php echo htmlspecialchars($medico['numero_colegiatura']); ?></small></td>
                            <td style="padding: 10px;"><?php echo htmlspecialchars($medico['especialidad']); ?></td>
                            <td style="padding: 10px; text-align: center; background: #e8f4f8;"><strong><?php echo $medico['cantidad_pacientes']; ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #999;">No hay médicos registrados aún.</p>
        <?php endif; ?>
    </div>
</div>

<style>
    input[type="text"], input[type="email"], input[type="password"] {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-family: Arial, sans-serif;
        box-sizing: border-box;
    }

    label {
        font-weight: bold;
        color: #333;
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
        font-weight: bold;
    }

    .btn-volver:hover {
        background: #5a6268;
    }
</style>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>
