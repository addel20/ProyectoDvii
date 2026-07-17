(function () {
    // Consumimos los datos desde nuestro nuevo archivo PHP usando el método GET
    window.fetch('datos_dialisis.php', {
        method: 'get'
    })
    .then((response) => response.json())
    .then((json) => renderChart(json))
    .catch((err) => console.log(err));

    function renderChart(dataset) {
        let ctx = document.getElementById('dialisisChart');
        let barChart = new Chart(ctx, {
            type: 'line', // Definimos el gráfico de tipo tendencia
            data: {
                // Mapeamos el arreglo para extraer solo las fechas
                labels: dataset.map((el) => el.fecha),
                datasets: [{
                    label: 'Balance Neto de Fluidos (ml)',
                    backgroundColor: 'rgba(23, 162, 184, 0.8)', // Color cian
                    borderColor: 'rgba(23, 162, 184, 1)',
                    // Mapeamos el arreglo para extraer los valores numéricos
                    data: dataset.map((el) => el.balance)
                }]
            },
            options: {
                responsive: true,
                scales: {
                    yAxes: [{
                        ticks: {
                            beginAtZero: true // Obligamos a que el eje Y empiece en cero
                        }
                    }],
                    xAxes: [{
                        ticks: {
                            autoSkip: false // Evitamos que se salten etiquetas en el eje X
                        }
                    }]
                }
            }
        });
    }
}());