
<?php
require_once 'config/conexion.php';

$mensaje = "";
$clase_alerta = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Capturar y limpiar ligeramente los datos del formulario
    $nombre = trim($_POST['nombre']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $rol = 'paciente'; // Por defecto, este formulario registrará pacientes

    
    try {
        
        if (empty($nombre) || empty($username) || empty($password)) {
            throw new Exception("Todos los campos son obligatorios.");
        }

        // Instanciar la conexión
        $dbObj = new Conexion();
        $conn = $dbObj->getConnection();

        
        $sqlCheck = "SELECT id_usuario FROM usuarios WHERE username = ?";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->bind_param("s", $username);
        $stmtCheck->execute();
        $stmtCheck->store_result();

        if ($stmtCheck->num_rows > 0) {
            throw new Exception("El nombre de usuario ya se encuentra registrado.");
        }
        $stmtCheck->close();

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // Iniciar una transacción para asegurar que se inserten ambos registros o ninguno
        $conn->begin_transaction();

        
        $sqlUser = "INSERT INTO usuarios (username, password, nombre_completo, rol) VALUES (?, ?, ?, ?)";
        $stmtUser = $conn->prepare($sqlUser);
        $stmtUser->bind_param("ssss", $username, $passwordHash, $nombre, $rol);
        
        if (!$stmtUser->execute()) {
            throw new Exception("Error al crear las credenciales de acceso.");
        }

        // Obtener el ID generado para el usuario recién creado
        $idUsuarioGenerado = $conn->insert_id;
        $stmtUser->close();

        
        $sqlPaciente = "INSERT INTO pacientes (id_usuario) VALUES (?)";
        $stmtPaciente = $conn->prepare($sqlPaciente);
        $stmtPaciente->bind_param("i", $idUsuarioGenerado);

        if (!$stmtPaciente->execute()) {
            throw new Exception("Error al registrar los datos del paciente.");
        }
        $idPacienteGenerado = $conn->insert_id;
        $stmtPaciente->close();

        // === ASIGNACIÓN AUTOMÁTICA DEL PACIENTE AL MÉDICO CON MENOS PACIENTES ===
        $sqlMedicoConMenosPacientes = "
            SELECT m.id_medico 
            FROM medicos m
            LEFT JOIN paciente_medico pm ON m.id_medico = pm.id_medico AND pm.activo = 1
            GROUP BY m.id_medico
            ORDER BY COUNT(pm.id_paciente) ASC
            LIMIT 1
        ";
        
        $stmtMedico = $conn->prepare($sqlMedicoConMenosPacientes);
        if ($stmtMedico->execute()) {
            $resM = $stmtMedico->get_result();
            if ($resM->num_rows > 0) {
                $filaMedico = $resM->fetch_assoc();
                $idMedicoPrincipal = $filaMedico['id_medico'];
                
                // Asignar el paciente al médico
                $sqlAsignarMedico = "INSERT IGNORE INTO paciente_medico (id_paciente, id_medico, notas_asignacion) VALUES (?, ?, ?)";
                $stmtAsignar = $conn->prepare($sqlAsignarMedico);
                $notasAsignacion = "Asignación automática al registro";
                $stmtAsignar->bind_param("iis", $idPacienteGenerado, $idMedicoPrincipal, $notasAsignacion);
                $stmtAsignar->execute();
                $stmtAsignar->close();
            }
        }
        $stmtMedico->close();

        $conn->commit();
        $dbObj->cerrar();

        $mensaje = "¡Registro completado con éxito! Ya puedes iniciar sesión.";
        $clase_alerta = "success";

    } catch (Exception $e) {
        
        if (isset($conn)) {
            $conn->rollback();
            $dbObj->cerrar();
        }
        $mensaje = $e->getMessage();
        $clase_alerta = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Home Care - Registro de Paciente</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor-formulario">
        <h2>Registro de Nuevo Paciente</h2>
        <p>Complete los siguientes campos para crear su cuenta en el sistema.</p>

        <?php if (!empty($mensaje)): ?>
            <div class="alerta <?php echo $clase_alerta; ?>">
                <?php echo $mensaje; ?>
            </div>
        <?php endif; ?>

        <form action="registro.php" method="POST">
            <div class="grupo-campo">
                <label for="nombre">Nombre Completo:</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>

            <div class="grupo-campo">
                <label for="username">Nombre de Usuario (Cédula o alias):</label>
                <input type="text" id="username" name="username" required>
            </div>

            <div class="grupo-campo">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" class="btn-guardar">Registrar Cuenta</button>
        </form>

        <p class="enlace-pie">¿Ya tiene una cuenta? <a href="index.php">Inicie sesión aquí</a></p>
    </div>
</body>
</html>