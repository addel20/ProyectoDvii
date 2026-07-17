<?php
include 'includes/header.php';
if ($_SESSION['rol'] !== 'paciente') { die("Acceso denegado."); }
?>

<a href="dialisis.php" class="btn-volver">← Volver a Diálisis</a>

<div class="row">
    <div class="col-lg-12">
        <h3 class="text-center" style="text-align: center; color: #333;">Visualización de Balances Hídricos</h3>
        <hr>
    </div>
</div>

//Contenedor del Canvas siguiendo las dimensiones sugeridas
<div style="display: flex; justify-content: center;">
    <div style="width: 850px; height: 750px; margin: auto;">
        <canvas id="dialisisChart"></canvas>
    </div>
</div>

//Importamos el script
<script src="js/ej_chart.js"></script>

<?php include 'includes/footer.php'; ?>