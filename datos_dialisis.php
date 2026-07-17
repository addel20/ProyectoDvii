<?php
session_start();
require_once 'config/conexion.php';

// Declaramos que el archivo devolverá un JSON, tal como lo indica el material didáctico
header('Content-Type: application/json');

$datos = [];

// Validamos que haya una sesión activa de paciente
if (isset($_SESSION['id_usuario']) && $_SESSION['rol'] === 'paciente') {
    $dbObj = new Conexion();
    $conn = $dbObj->getConnection();
    
    // 1. Obtener el id_paciente
    $sqlP = "SELECT id_paciente FROM pacientes WHERE id_usuario = ?";
    $stmtP = $conn->prepare($sqlP);
    $stmtP->bind_param("i", $_SESSION['id_usuario']);
    $stmtP->execute();
    $resP = $stmtP->get_result();
    
    if ($resP->num_rows > 0) {
        $id_paciente = $resP->fetch_assoc()['id_paciente'];
        
        // 2. Extraer los datos reales de la base de datos para simular el arreglo asociativo
        $sqlDatos = "SELECT fecha_tratamiento, total_balance_final FROM balance_hidrico WHERE id_paciente = ? ORDER BY fecha_tratamiento ASC";
        $stmtDatos = $conn->prepare($sqlDatos);
        $stmtDatos->bind_param("i", $id_paciente);
        $stmtDatos->execute();
        $resDatos = $stmtDatos->get_result();
        
        while ($fila = $resDatos->fetch_assoc()) {
            // Llenamos el arreglo con las etiquetas (fecha) y los valores (balance)
            $datos[] = [
                'fecha' => date('d/m/Y', strtotime($fila['fecha_tratamiento'])), 
                'balance' => $fila['total_balance_final']
            ];
        }
        $stmtDatos->close();
    }
    $stmtP->close();
    $dbObj->cerrar();
}

// Codificamos el arreglo PHP a formato JSON para que JavaScript lo pueda leer[cite: 6]
echo json_encode($datos);
?>