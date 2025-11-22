<?php
// PROTECCIÓN: Si no hay sesión, NO mostrar sidebar
if (!isset($_SESSION[SESSION_NAME])) {
    return; // Salir sin renderizar nada
}

// Obtener datos de sesión de forma segura
$sesion = $_SESSION[SESSION_NAME];
$rol = $sesion['rol'] ?? '';
?>
<nav class="sidebar">
    <div class="logo">
        <i class="fas fa-user-md"></i>
        <h2>System_Doc</h2>
    </div>
    <ul class="nav-menu">
        <?php if ($rol === ROL_SUPER_ADMIN): ?>
            <li><a href="<?= BASE_URL ?>/admin/dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard Admin</a></li>
            <li><a href="<?= BASE_URL ?>/admin/crudUsuarios"><i class="fas fa-users"></i> Gestión Usuarios</a></li>
            <li><a href="<?= BASE_URL ?>/admin/gestionarPagos"><i class="fas fa-dollar-sign"></i> Gestión Pagos</a></li>
        <?php elseif ($rol === ROL_DOCTOR): ?>
            <li><a href="<?= BASE_URL ?>/doctor/dashboard"><i class="fas fa-tachometer-alt"></i> Mi Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/doctor/pacientes"><i class="fas fa-procedures"></i> Pacientes</a></li>
            <li><a href="<?= BASE_URL ?>/doctor/estadisticas"><i class="fas fa-chart-bar"></i> Estadísticas</a></li>
            <li><a href="<?= BASE_URL ?>/doctor/bitacoraCompleta"><i class="fas fa-clipboard-list"></i> Bitácora</a></li>
            <li><a href="<?= BASE_URL ?>/doctor/controlEnfermera"><i class="fas fa-user-nurse"></i> Control Enfermera</a></li>
        <?php elseif ($rol === ROL_SECRETARIA): ?>
            <li><a href="<?= BASE_URL ?>/secretaria/dashboard"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/secretaria/pacientes"><i class="fas fa-procedures"></i> Pacientes</a></li>
            <li><a href="<?= BASE_URL ?>/secretaria/citas"><i class="fas fa-calendar-check"></i> Citas</a></li>
        <?php endif; ?>
        <li><a href="<?= BASE_URL ?>/auth/logout"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
    </ul>
    <div class="user-info">
        <img src="<?= UPLOADS_URL ?>/profile_photos/<?= $sesion['foto'] ?? 'default.png' ?>" alt="Perfil">
        <span><?= htmlspecialchars($sesion['nombres']) ?></span>
    </div>
</nav>