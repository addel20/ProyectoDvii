<?php
session_start();

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'paciente') {
    header("Location: index.php");
    exit();
}

require_once 'config/conexion.php';

$id_usuario = $_SESSION['id_usuario'];

$dbObj = new Conexion();
$conn = $dbObj->getConnection();

// Obtener id del paciente
$sqlPaciente = "SELECT id_paciente FROM pacientes WHERE id_usuario = ?";
$stmt = $conn->prepare($sqlPaciente);
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result = $stmt->get_result();

$id_paciente = null;

if($result->num_rows > 0){
    $id_paciente = $result->fetch_assoc()['id_paciente'];
}

$stmt->close();

$fechas = [];
$niveles = [];

if($id_paciente){

    $sql = "SELECT fecha, nivel_glucosa
            FROM glicemia
            WHERE id_paciente=?
            ORDER BY fecha ASC, hora ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i",$id_paciente);
    $stmt->execute();

    $resultado = $stmt->get_result();

    while($fila = $resultado->fetch_assoc()){

        $fechas[] = date("d/m", strtotime($fila['fecha']));
        $niveles[] = $fila['nivel_glucosa'];

    }

    $stmt->close();
}

$dbObj->cerrar();
?>

<!DOCTYPE html>
<html lang="es">
<head>

<meta charset="UTF-8">
<title>Analítica de Glicemia</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<link rel="stylesheet" href="css/estilos.css">

<style>

.grafica{

    width:90%;
    max-width:900px;
    margin:auto;

}

</style>

</head>
<body>

<div class="modulo-container">

<a href="glicemia.php" class="btn-volver">← Volver</a>

<h2>Tendencia de Glicemia</h2>

<div class="grafica">

<canvas id="graficaGlucosa"></canvas>

</div>

</div>

<script>

const ctx = document.getElementById('graficaGlucosa');

new Chart(ctx,{

    type:'line',

    data:{

        labels: <?php echo json_encode($fechas); ?>,

        datasets:[{

            label:'Nivel de glucosa (mg/dL)',

            data: <?php echo json_encode($niveles); ?>,

            borderColor:'rgb(75,192,192)',

            backgroundColor:'rgba(75,192,192,0.2)',

            tension:0.3,

            fill:true

        }]

    },

    options:{

        responsive:true,

        plugins:{
            legend:{
                display:true
            }
        },

        scales:{

            y:{

                beginAtZero:false,

                title:{
                    display:true,
                    text:'mg/dL'
                }

            },

            x:{

                title:{
                    display:true,
                    text:'Fecha'
                }

            }

        }

    }

});

</script>

</body>
</html>