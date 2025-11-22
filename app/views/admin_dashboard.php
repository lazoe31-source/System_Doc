<?php
// Protección de sesión
if (!isset($_SESSION[SESSION_NAME])) {
    header('Location: ' . BASE_URL . '/auth/login');
    exit();
}
?>
<!-- Header Premium -->
<header class="admin-header">
    <div class="header-left">
        <div class="system-logo">
            <i class="fas fa-heartbeat"></i>
            <h1>System_Doc</h1>
        </div>
        <div class="search-box">
            <input type="text" placeholder="Buscar doctores, pacientes, facturas...">
            <i class="fas fa-search"></i>
        </div>
    </div>
    
    <div class="header-right">
        <div class="notifications-dropdown">
            <button class="notification-bell" onclick="showPaymentNotification('Dr. García', 'overdue')">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">3</span>
            </button>
        </div>
        
        <div class="user-profile">
            <img src="<?= UPLOADS_URL ?>/profile_photos/<?= $_SESSION[SESSION_NAME]['foto'] ?? 'default.png' ?>" alt="Admin">
            <span><?= $_SESSION[SESSION_NAME]['nombres'] ?></span>
        </div>
    </div>
</header>

<!-- Toast Notifications -->
<script src="<?= JS_URL ?>/admin-toasts.js"></script>

<!-- Contenido Principal -->
<div class="main-content">
    <div class="bento-grid">
        
        <!-- Estadísticas Generales -->
        <!-- Estadísticas Generales (Panel Compacto) -->
<div class="bento-item bento-wide">
    <h2><i class="fas fa-chart-line"></i> Panel de Control</h2>
    <div class="stats-grid-premium compact">
        <div class="stat-card-premium doctors">
            <div class="stat-icon">
                <i class="fas fa-user-md"></i>
            </div>
            <div class="stat-number"><?= $total_doctores ?? 0 ?></div>
            <div class="stat-label">Doctores Activos</div>
        </div>
        
        <div class="stat-card-premium secretaries">
            <div class="stat-icon">
                <i class="fas fa-user-nurse"></i>
            </div>
            <div class="stat-number"><?= $total_secretarias ?? 0 ?></div>
            <div class="stat-label">Secretarias</div>
        </div>
        
        <div class="stat-card-premium payments">
            <div class="stat-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
            <div class="stat-number"><?= count($doctores_morosos ?? []) ?></div>
            <div class="stat-label">Pagos Atrasados</div>
        </div>
    </div>
</div>
        <!-- Usuarios Activos en Tiempo Real -->
        <div class="bento-item bento-tall">
            <h2><i class="fas fa-wifi"></i> Usuarios Online</h2>
            <div class="active-users-grid" id="active-users">
                <?php foreach ($sesiones_activas ?? [] as $sesion): ?>
                <div class="user-card">
                    <div class="user-avatar">
                        <?= substr($sesion['nombres'], 0, 1) . substr($sesion['apellidos'], 0, 1) ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?= $sesion['nombres'] ?> <?= $sesion['apellidos'] ?></div>
                        <div class="user-role"><?= ucfirst($sesion['rol']) ?></div>
                    </div>
                    <div class="user-status online"></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Gestión de Pagos (CRÍTICO) -->
        <div class="bento-item bento-wide">
            <h2><i class="fas fa-exclamation-triangle"></i> Gestión de Pagos</h2>
            <div class="payment-status-list">
                <?php foreach ($pagos_pendientes ?? [] as $pago): ?>
                <div class="payment-item">
                    <div class="payment-info">
                        <div class="payment-doctor">Dr. <?= $pago['nombres'] ?> <?= $pago['apellidos'] ?></div>
                        <div class="payment-status <?= $pago['estado'] ?>">
                            Estado: <?= ucfirst($pago['estado']) ?> - $<?= $pago['monto'] ?>
                        </div>
                    </div>
                    <div class="payment-actions">
                        <button class="payment-btn notify" onclick="notificarPago(<?= $pago['doctor_id'] ?>)">
                            <i class="fas fa-paper-plane"></i> Notificar
                        </button>
                        <button class="payment-btn block" onclick="bloquearDoctor(<?= $pago['doctor_id'] ?>)">
                            <i class="fas fa-lock"></i> Bloquear
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Acciones Rápidas -->
        <div class="bento-item bento-medium">
            <h2><i class="fas fa-bolt"></i> Acciones Rápidas</h2>
            <div class="quick-actions">
                <button class="action-btn primary" onclick="location.href='<?= BASE_URL ?>/admin/crudUsuarios'">
                    <i class="fas fa-user-plus"></i> Nuevo Doctor
                </button>
                <button class="action-btn secondary" onclick="location.href='<?= BASE_URL ?>/admin/gestionarPagos'">
                    <i class="fas fa-money-bill-wave"></i> Ver Todos los Pagos
                </button>
                <button class="action-btn accent" onclick="generarReporte()">
                    <i class="fas fa-file-medical"></i> Reporte Mensual
                </button>
            </div>
        </div>

        <!-- Estadísticas Gráficas -->
        <div class="bento-item bento-large">
            <h2><i class="fas fa-chart-area"></i> Estadísticas de Uso</h2>
            <canvas id="estadisticasChart" width="400" height="200"></canvas>
        </div>

    </div>
</div>

<!-- Scripts del Dashboard -->
<script>
// Funciones de acción rápida
function notificarPago(doctorId) {
    fetch('<?= BASE_URL ?>/admin/enviarNotificacionPago/' + doctorId)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showSuccess('Notificación Enviada', 'El doctor ha sido notificado por WhatsApp');
            } else {
                showError('Error', 'No se pudo enviar la notificación');
            }
        });
}

function bloquearDoctor(doctorId) {
    if (confirm('¿Seguro que quieres bloquear este doctor? No podrá acceder hasta pagar.')) {
        fetch('<?= BASE_URL ?>/admin/toggleEstado/' + doctorId)
            .then(() => {
                showSuccess('Doctor Bloqueado', 'El acceso ha sido restringido');
                setTimeout(() => location.reload(), 1500);
            });
    }
}

function generarReporte() {
    showSuccess('Reporte Generado', 'El reporte mensual ha sido descargado');
    // Aquí iría la lógica de generación de PDF
}

// Inicializar gráfico
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('estadisticasChart').getContext('2d');
    
    // Datos de ejemplo - reemplazar con datos reales del backend
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Doctores', 'Secretarias', 'Pacientes', 'Citas', 'Ingresos'],
            datasets: [{
                label: 'Totales',
                data: [<?= $total_doctores ?? 0 ?>, <?= $total_secretarias ?? 0 ?>, 0, 0, 0],
                backgroundColor: [
                    'rgba(14, 165, 233, 0.8)',
                    'rgba(139, 92, 246, 0.8)',
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(245, 158, 11, 0.8)',
                    'rgba(239, 68, 68, 0.8)'
                ],
                borderColor: [
                    'rgba(14, 165, 233, 1)',
                    'rgba(139, 92, 246, 1)',
                    'rgba(16, 185, 129, 1)',
                    'rgba(245, 158, 11, 1)',
                    'rgba(239, 68, 68, 1)'
                ],
                borderWidth: 2,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: 'white',
                    bodyColor: 'white'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255,255,255,0.1)' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
    
    // Actualizar usuarios activos cada 5 segundos
    setInterval(() => {
        fetch('<?= BASE_URL ?>/admin/getSesionesAjax')
            .then(r => r.json())
            .then(users => {
                const container = document.getElementById('active-users');
                container.innerHTML = users.map(u => `
                    <div class="user-card">
                        <div class="user-avatar">${u.nombres[0]}${u.apellidos[0]}</div>
                        <div class="user-details">
                            <div class="user-name">${u.nombres} ${u.apellidos}</div>
                            <div class="user-role">${u.rol}</div>
                        </div>
                        <div class="user-status ${u.activa ? 'online' : 'offline'}"></div>
                    </div>
                `).join('');
            });
    }, 5000);
});
</script>

<!-- CSS adicional para botones de acción rápida -->
<style>
.quick-actions {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-top: 20px;
}

.action-btn {
    padding: 18px;
    border: none;
    border-radius: 16px;
    color: white;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
}

.action-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.6s;
}

.action-btn:hover::before {
    left: 100%;
}

.action-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
}

.action-btn.primary {
    background: linear-gradient(135deg, var(--primary-medical), var(--primary-dark));
}

.action-btn.secondary {
    background: linear-gradient(135deg, var(--secondary-medical), #059669);
}

.action-btn.accent {
    background: linear-gradient(135deg, var(--accent-medical), #7c3aed);
}
</style>