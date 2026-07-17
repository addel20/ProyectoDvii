<?php
include 'includes/header.php';
require_once 'config/conexion.php';

if ($_SESSION['rol'] !== 'admin') { die("Acceso exclusivo para administradores."); }

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

$mensaje = "";
$clase_alerta = "";

// Procesar cambio de rol
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cambiar_rol'])) {
    try {
        $id_usuario = intval($_POST['id_usuario']);
        $nuevo_rol = trim($_POST['nuevo_rol']);

        if ($id_usuario <= 0 || empty($nuevo_rol)) {
            throw new Exception("Debe seleccionar un usuario y un rol válidos.");
        }

        // Validar que el rol sea válido
        $roles_validos = ['paciente', 'medico', 'admin'];
        if (!in_array($nuevo_rol, $roles_validos)) {
            throw new Exception("El rol seleccionado no es válido.");
        }

        // Obtener información actual del usuario
        $sqlGetUser = "SELECT u.rol, u.username, u.nombre_completo FROM usuarios u WHERE id_usuario = ?";
        $stmtGet = $conn->prepare($sqlGetUser);
        $stmtGet->bind_param("i", $id_usuario);
        $stmtGet->execute();
        $resultGet = $stmtGet->get_result();

        if ($resultGet->num_rows === 0) {
            throw new Exception("El usuario no existe.");
        }

        $usuarioActual = $resultGet->fetch_assoc();
        $rol_anterior = $usuarioActual['rol'];
        $stmtGet->close();

        // Evitar que se cambie el rol del admin actual
        if ($id_usuario == $_SESSION['id_usuario'] && $nuevo_rol !== 'admin') {
            throw new Exception("No puedes cambiar tu propio rol de administrador.");
        }

        if ($rol_anterior === $nuevo_rol) {
            throw new Exception("El usuario ya tiene asignado ese rol.");
        }

        $conn->begin_transaction();

        // Actualizar rol en usuarios
        $sqlUpdate = "UPDATE usuarios SET rol = ? WHERE id_usuario = ?";
        $stmtUpdate = $conn->prepare($sqlUpdate);
        $stmtUpdate->bind_param("si", $nuevo_rol, $id_usuario);

        if (!$stmtUpdate->execute()) {
            throw new Exception("Error al actualizar el rol: " . $stmtUpdate->error);
        }

        $stmtUpdate->close();

        // Limpiar datos del rol anterior si es necesario
        if ($rol_anterior === 'paciente' && $nuevo_rol !== 'paciente') {
            // Mantener registros históricos pero no eliminar
        } elseif ($rol_anterior === 'medico' && $nuevo_rol !== 'medico') {
            // Mantener registros históricos pero no eliminar
        }

        $conn->commit();

        $mensaje = "¡Rol del usuario '{$usuarioActual['nombre_completo']}' cambió de <strong>" . strtoupper($rol_anterior) . "</strong> a <strong>" . strtoupper($nuevo_rol) . "</strong> exitosamente!";
        $clase_alerta = "success";

        $_POST = array();

    } catch (Exception $e) {
        $conn->rollback();
        $mensaje = "Error: " . $e->getMessage();
        $clase_alerta = "error";
    }
}

// Parámetros de búsqueda/filtrado (GET)
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_rol = isset($_GET['filter_rol']) ? trim($_GET['filter_rol']) : '';

// Construir consulta segura con parámetros opcionales
$where = '';
$params = array();
$types = '';

if ($filter_rol !== '' && in_array($filter_rol, ['paciente','medico','admin'])) {
    $where .= " AND rol = ?";
    $types .= 's';
    $params[] = $filter_rol;
}

if ($q !== '') {
    $where .= " AND (nombre_completo LIKE ? OR username LIKE ? OR rol LIKE ?)";
    $types .= 'sss';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sqlUsuarios = "SELECT id_usuario, username, nombre_completo, rol, email FROM usuarios WHERE 1=1 " . $where . " ORDER BY nombre_completo ASC";

$stmtUsers = $conn->prepare($sqlUsuarios);
if ($stmtUsers) {
    if ($types !== '') {
        // bind_param requiere referencias
        $bind_names = array();
        $bind_names[] = $types;
        for ($i = 0; $i < count($params); $i++) {
            $bind_name = 'bind' . $i;
            $$bind_name = $params[$i];
            $bind_names[] = &$$bind_name;
        }
        call_user_func_array(array($stmtUsers, 'bind_param'), $bind_names);
    }
    $stmtUsers->execute();
    $resultadoUsuarios = $stmtUsers->get_result();
} else {
    // Fallback: ejecutar sin prepared (raro, pero evita romper la página)
    $resultadoUsuarios = $conn->query("SELECT id_usuario, username, nombre_completo, rol, email FROM usuarios ORDER BY nombre_completo ASC");
}
?>

<a href="dashboard.php" class="btn-volver">← Volver al Dashboard</a>
<a href="admin.php" class="btn-volver">← Volver a Administración</a>

<h3 class="seccion-titulo">Cambiar Rol de Usuarios</h3>

<?php if (!empty($mensaje)): ?>
    <div class="alerta alerta-<?php echo $clase_alerta; ?>">
        <?php echo $mensaje; ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 30px; margin-top: 30px;">
    <!-- Formulario de cambio de rol -->
    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">
        <h4>Cambiar Rol de Usuario</h4>
        <form method="POST" style="display: flex; flex-direction: column; gap: 15px;">
            <div>
                <label for="id_usuario">Seleccionar Usuario *</label>
                <select id="id_usuario" name="id_usuario" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">-- Seleccione un usuario --</option>
                    <?php if ($resultadoUsuarios && $resultadoUsuarios->num_rows > 0): ?>
                        <?php $resultadoUsuarios->data_seek(0); ?>
                        <?php while($usuario = $resultadoUsuarios->fetch_assoc()): ?>
                            <option value="<?php echo $usuario['id_usuario']; ?>">
                                <?php echo htmlspecialchars($usuario['nombre_completo']); ?> 
                                (<?php echo strtoupper($usuario['rol']); ?>)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <label for="nuevo_rol">Asignar Nuevo Rol *</label>
                <select id="nuevo_rol" name="nuevo_rol" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                    <option value="">-- Seleccione un rol --</option>
                    <option value="paciente">👤 Paciente</option>
                    <option value="medico">👨‍⚕️ Médico</option>
                    <option value="admin">🔐 Administrador</option>
                </select>
            </div>

            <button type="submit" name="cambiar_rol" class="btn-crear" style="background: #ffc107; color: #333; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
                Cambiar Rol
            </button>
        </form>
    </div>

    <!-- Tabla de usuarios -->
    <div>
        <h4>Usuarios Registrados</h4>
        <form method="GET" id="formBuscar" style="margin-bottom: 15px; display:flex; gap:8px; align-items:center;">
            <input type="text" name="q" id="buscarUsuarios" value="<?php echo htmlspecialchars($q); ?>" placeholder="🔍 Buscar por nombre, usuario o rol..." style="flex:1; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.95em;">
            <select name="filter_rol" id="filterRol" style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 0.95em;">
                <option value="">Todos los roles</option>
                <option value="paciente" <?php echo $filter_rol === 'paciente' ? 'selected' : ''; ?>>Paciente</option>
                <option value="medico" <?php echo $filter_rol === 'medico' ? 'selected' : ''; ?>>Médico</option>
                <option value="admin" <?php echo $filter_rol === 'admin' ? 'selected' : ''; ?>>Administrador</option>
            </select>
            <button type="submit" class="btn-crear" style="background: #007bff; color: #fff; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Filtrar</button>
            <a href="cambiar_rol.php" class="btn-volver" style="background:#6c757d; padding:8px 12px;">Limpiar</a>
        </form>
        <?php if ($resultadoUsuarios && $resultadoUsuarios->num_rows > 0): ?>
            <div style="max-height: 500px; overflow-y: auto;">
                <table id="tablaUsuarios" style="width: 100%; border-collapse: collapse; font-size: 0.9em;">
                    <thead>
                        <tr style="background: #007bff; color: white; position: sticky; top: 0;">
                            <th style="padding: 10px; text-align: left;">Nombre Completo</th>
                            <th style="padding: 10px; text-align: center;">Usuario</th>
                            <th style="padding: 10px; text-align: center;">Rol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $resultadoUsuarios->data_seek(0); ?>
                        <?php while($usuario = $resultadoUsuarios->fetch_assoc()): ?>
                            <tr style="border-bottom: 1px solid #ddd; background: #fff;" class="fila-usuario" data-id="<?php echo $usuario['id_usuario']; ?>" data-nombre="<?php echo strtolower(htmlspecialchars($usuario['nombre_completo'])); ?>" data-usuario="<?php echo strtolower(htmlspecialchars($usuario['username'])); ?>" data-rol="<?php echo strtolower($usuario['rol']); ?>">
                                <td style="padding: 10px;"><strong><?php echo htmlspecialchars($usuario['nombre_completo']); ?></strong></td>
                                <td style="padding: 10px; text-align: center;">
                                    <code style="background: #e8e8e8; padding: 3px 6px; border-radius: 3px;">
                                        <?php echo htmlspecialchars($usuario['username']); ?>
                                    </code>
                                </td>
                                <td style="padding: 10px; text-align: center;">
                                    <?php 
                                        $rol = strtoupper($usuario['rol']);
                                        $color = $usuario['rol'] === 'paciente' ? '#d4edda' : ($usuario['rol'] === 'medico' ? '#d1ecf1' : '#fff3cd');
                                        $textcolor = $usuario['rol'] === 'paciente' ? '#155724' : ($usuario['rol'] === 'medico' ? '#0c5460' : '#856404');
                                    ?>
                                    <span style="background: <?php echo $color; ?>; color: <?php echo $textcolor; ?>; padding: 5px 10px; border-radius: 3px; font-weight: bold;">
                                        <?php echo $rol; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #999;">No hay usuarios registrados.</p>
        <?php endif; ?>
    </div>
</div>

<style>
    select {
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

    code {
        font-family: 'Courier New', monospace;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('buscarUsuarios');
    const filter = document.getElementById('filterRol');
    const filasSelector = '#tablaUsuarios tbody .fila-usuario';

    function updateUserSelect() {
        const select = document.getElementById('id_usuario');
        if (!select) return;
        const current = select.value;
        const firstOption = document.createElement('option');
        firstOption.value = '';
        firstOption.textContent = '-- Seleccione un usuario --';

        // Reconstruir opciones
        const fragment = document.createDocumentFragment();
        fragment.appendChild(firstOption);

        document.querySelectorAll(filasSelector).forEach(fila => {
            if (fila.style.display === 'none') return;
            const id = fila.dataset.id;
            const rol = fila.dataset.rol;
            const nombreTexto = fila.querySelector('td').textContent.trim();

            const opt = document.createElement('option');
            opt.value = id;
            opt.textContent = nombreTexto + ' (' + rol.toUpperCase() + ')';
            fragment.appendChild(opt);
        });

        select.innerHTML = '';
        select.appendChild(fragment);

        if (current) {
            const exists = Array.from(select.options).some(o => o.value === current);
            if (exists) select.value = current;
        }
    }

    function applyFilter() {
        const busqueda = input.value.toLowerCase();
        const filtro = filter.value.toLowerCase();
        const filas = document.querySelectorAll(filasSelector);

        filas.forEach(fila => {
            const nombre = fila.dataset.nombre;
            const usuario = fila.dataset.usuario;
            const rol = fila.dataset.rol;

            let visible = true;
            if (busqueda && !(nombre.includes(busqueda) || usuario.includes(busqueda) || rol.includes(busqueda))) visible = false;
            if (filtro && rol !== filtro) visible = false;

            fila.style.display = visible ? '' : 'none';
        });

        updateUserSelect();
    }

    input.addEventListener('keyup', applyFilter);
    filter.addEventListener('change', function() {
        // Aplicar filtro en cliente inmediatamente
        applyFilter();
    });

    // Aplicar filtro inicial por si el servidor devolvió ya un subconjunto
    applyFilter();
});
</script>

<?php $dbObj->cerrar(); include 'includes/footer.php'; ?>
