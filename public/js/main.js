document.addEventListener('DOMContentLoaded', function() {
    // Actualizar sesiones activas en tiempo real para admin
    if (document.getElementById('sesiones-activas')) {
        setInterval(actualizarSesiones, 5000);
    }

    // Inicializar gráficos
    if (document.getElementById('grafico-pacientes')) {
        inicializarGraficos();
    }
});

function actualizarSesiones() {
    fetch(`${BASE_URL}/admin/getSesionesAjax`)
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('sesiones-activas');
            container.innerHTML = data.map(sesion => `
                <div class="sesion-item">
                    <i class="fas fa-circle text-success"></i>
                    <span>${sesion.nombres} ${sesion.apellidos}</span>
                    <small>${sesion.rol}</small>
                </div>
            `).join('');
        });
}

function inicializarGraficos() {
    const ctx = document.getElementById('grafico-pacientes').getContext('2d');
    
    fetch(`${BASE_URL}/doctor/getEstadisticasAjax?tipo=mensual`)
        .then(response => response.json())
        .then(data => {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.map(d => d.label),
                    datasets: [{
                        label: 'Pacientes',
                        data: data.map(d => d.pacientes),
                        borderColor: '#0066cc',
                        backgroundColor: 'rgba(0, 102, 204, 0.1)',
                        tension: 0.4
                    }, {
                        label: 'Ingresos ($)',
                        data: data.map(d => d.ingresos),
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Estadísticas Mensuales'
                        }
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            grid: { drawOnChartArea: false },
                        }
                    }
                }
            });
        });
}