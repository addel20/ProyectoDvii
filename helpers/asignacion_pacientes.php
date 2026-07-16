<?php
/**
 * Funciones helper para asignación automática de pacientes a médicos
 * 
 * Este archivo contiene funciones para gestionar la asignación automática
 * de pacientes al médico con menos pacientes asignados.
 */

/**
 * Asigna automáticamente un paciente al médico con menos pacientes
 * 
 * @param mysqli $conn Conexión a la base de datos
 * @param int $id_paciente ID del paciente a asignar
 * @param string $notas_asignacion Notas opcionales sobre la asignación
 * @return array ['success' => bool, 'message' => string, 'id_medico' => int|null]
 */
function asignar_paciente_a_medico_disponible($conn, $id_paciente, $notas_asignacion = '') {
    try {
        // Buscar el médico con menos pacientes activos
        $sqlMedicoConMenosPacientes = "
            SELECT m.id_medico, u.nombre_completo, COUNT(pm.id_paciente) as cantidad_pacientes
            FROM medicos m
            JOIN usuarios u ON m.id_usuario = u.id_usuario
            LEFT JOIN paciente_medico pm ON m.id_medico = pm.id_medico AND pm.activo = 1
            GROUP BY m.id_medico, u.nombre_completo
            ORDER BY cantidad_pacientes ASC
            LIMIT 1
        ";
        
        $stmtMedico = $conn->prepare($sqlMedicoConMenosPacientes);
        if (!$stmtMedico) {
            throw new Exception("Error en la preparación de la consulta: " . $conn->error);
        }
        
        if (!$stmtMedico->execute()) {
            throw new Exception("Error al ejecutar la consulta: " . $stmtMedico->error);
        }
        
        $resMedico = $stmtMedico->get_result();
        
        if ($resMedico->num_rows === 0) {
            $stmtMedico->close();
            return [
                'success' => false,
                'message' => 'No hay médicos disponibles en el sistema',
                'id_medico' => null
            ];
        }
        
        $filaMedico = $resMedico->fetch_assoc();
        $idMedicoPrincipal = $filaMedico['id_medico'];
        $nombreMedico = $filaMedico['nombre_completo'];
        $cantidadPacientes = $filaMedico['cantidad_pacientes'];
        
        $stmtMedico->close();
        
        // Asignar el paciente al médico
        $sqlAsignarMedico = "
            INSERT IGNORE INTO paciente_medico (id_paciente, id_medico, notas_asignacion) 
            VALUES (?, ?, ?)
        ";
        
        $stmtAsignar = $conn->prepare($sqlAsignarMedico);
        if (!$stmtAsignar) {
            throw new Exception("Error en la preparación de la asignación: " . $conn->error);
        }
        
        $stmtAsignar->bind_param("iis", $id_paciente, $idMedicoPrincipal, $notas_asignacion);
        
        if (!$stmtAsignar->execute()) {
            throw new Exception("Error al asignar el paciente: " . $stmtAsignar->error);
        }
        
        $stmtAsignar->close();
        
        return [
            'success' => true,
            'message' => "Paciente asignado exitosamente a {$nombreMedico} (actualmente {$cantidadPacientes} pacientes)",
            'id_medico' => $idMedicoPrincipal
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage(),
            'id_medico' => null
        ];
    }
}

/**
 * Obtiene la cantidad de pacientes asignados a un médico
 * 
 * @param mysqli $conn Conexión a la base de datos
 * @param int $id_medico ID del médico
 * @return int Cantidad de pacientes activos asignados
 */
function obtener_cantidad_pacientes_medico($conn, $id_medico) {
    try {
        $sql = "
            SELECT COUNT(pm.id_paciente) as cantidad
            FROM paciente_medico pm
            WHERE pm.id_medico = ? AND pm.activo = 1
        ";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Error en la preparación: " . $conn->error);
        }
        
        $stmt->bind_param("i", $id_medico);
        $stmt->execute();
        
        $resultado = $stmt->get_result();
        $fila = $resultado->fetch_assoc();
        
        $stmt->close();
        
        return intval($fila['cantidad']);
        
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Obtiene información del médico con menos pacientes
 * 
 * @param mysqli $conn Conexión a la base de datos
 * @return array|false ['id_medico' => int, 'nombre' => string, 'especialidad' => string, 'pacientes' => int] o false
 */
function obtener_medico_menos_cargado($conn) {
    try {
        $sql = "
            SELECT m.id_medico, u.nombre_completo, m.especialidad, COUNT(pm.id_paciente) as cantidad_pacientes
            FROM medicos m
            JOIN usuarios u ON m.id_usuario = u.id_usuario
            LEFT JOIN paciente_medico pm ON m.id_medico = pm.id_medico AND pm.activo = 1
            GROUP BY m.id_medico, u.nombre_completo, m.especialidad
            ORDER BY cantidad_pacientes ASC
            LIMIT 1
        ";
        
        $resultado = $conn->query($sql);
        if (!$resultado || $resultado->num_rows === 0) {
            return false;
        }
        
        $fila = $resultado->fetch_assoc();
        return [
            'id_medico' => intval($fila['id_medico']),
            'nombre' => $fila['nombre_completo'],
            'especialidad' => $fila['especialidad'],
            'pacientes' => intval($fila['cantidad_pacientes'])
        ];
        
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Obtiene la carga de trabajo de todos los médicos
 * 
 * @param mysqli $conn Conexión a la base de datos
 * @return array Lista de médicos con su cantidad de pacientes
 */
function obtener_carga_medicos($conn) {
    try {
        $sql = "
            SELECT m.id_medico, u.nombre_completo, m.especialidad, m.clinica, 
                   COUNT(pm.id_paciente) as cantidad_pacientes
            FROM medicos m
            JOIN usuarios u ON m.id_usuario = u.id_usuario
            LEFT JOIN paciente_medico pm ON m.id_medico = pm.id_medico AND pm.activo = 1
            GROUP BY m.id_medico, u.nombre_completo, m.especialidad, m.clinica
            ORDER BY cantidad_pacientes ASC
        ";
        
        $resultado = $conn->query($sql);
        if (!$resultado) {
            return [];
        }
        
        $medicos = [];
        while ($fila = $resultado->fetch_assoc()) {
            $medicos[] = [
                'id_medico' => intval($fila['id_medico']),
                'nombre' => $fila['nombre_completo'],
                'especialidad' => $fila['especialidad'],
                'clinica' => $fila['clinica'],
                'cantidad_pacientes' => intval($fila['cantidad_pacientes'])
            ];
        }
        
        return $medicos;
        
    } catch (Exception $e) {
        return [];
    }
}
?>
