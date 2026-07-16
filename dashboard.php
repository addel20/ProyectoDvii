<?php

include 'includes/header.php';
$rol = $_SESSION['rol'];
?>

<h3 class="seccion-titulo">Panel Principal</h3>
<p>Bienvenido al sistema. Seleccione el módulo al que desea ingresar:</p>

<div class="modulos" style="display: flex; gap: 20px; margin-top: 30px;">
    
    <?php if ($rol === 'paciente'): ?>
        <div class="modulo-card">
            <h4>Control de Glicemia</h4>
            <a href="glicemia.php" style="display:inline-block; padding:10px; background:#007bff; color:white; border-radius:4px; text-decoration:none;">Ingresar</a>
        </div>
        <div class="modulo-card">
            <h4>Diálisis Peritoneal</h4>
            <a href="dialisis.php" style="display:inline-block; padding:10px; background:#17a2b8; color:white; border-radius:4px; text-decoration:none;">Ingresar</a>
        </div>
        <div class="modulo-card">
            <h4>Analítica Visual</h4>
            <a href="analitica.php" style="display:inline-block; padding:10px; background:#ffc107; color:black; border-radius:4px; text-decoration:none;">Ver Gráficos</a>
        </div>
    <?php endif; ?>

    <?php if ($rol === 'medico'): ?>
        <div class="modulo-card">
            <h4>Control de Pacientes</h4>
            <p>Visualice los historiales clínicos.</p>
            <a href="medico.php" style="display:inline-block; padding:10px; background:#28a745; color:white; border-radius:4px; text-decoration:none;">Ver Pacientes</a>
        </div>
    <?php endif; ?>

    <?php if ($rol === 'admin'): ?>
        <div class="modulo-card">
            <h4>Gestión del Sistema</h4>
            <p>Administración de usuarios y roles.</p>
            <a href="admin.php" style="display:inline-block; padding:10px; background:#dc3545; color:white; border-radius:4px; text-decoration:none;">Ver Usuarios</a>
        </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>