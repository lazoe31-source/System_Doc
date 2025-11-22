<?php if (isset($_SESSION[SESSION_NAME])): ?>
<!-- Header Premium para Admin -->
<!-- Dentro de <head> -->
    <header class="admin-header">
    <!-- CSS Premium -->
<link rel="stylesheet" href="<?= CSS_URL ?>/style.css">
<link rel="stylesheet" href="<?= CSS_URL ?>/responsive.css">
<link rel="stylesheet" href="<?= CSS_URL ?>/admin-dashboard.css">

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Toast JS -->
<script src="<?= JS_URL ?>/admin-toasts.js"></script>
    <div class="header-left">
        <div class="system-logo">
            <i class="fas fa-heartbeat"></i>
            <h1>System_Doc</h1>
        </div>
        <div class="search-box">
            <input type="text" id="globalSearch" placeholder="Buscar doctores, pacientes, facturas...">
            <i class="fas fa-search"></i>
        </div>
    </div>
    
    <div class="header-right">
        <div class="notifications-dropdown">
            <button class="notification-bell" onclick="showPaymentNotification('Dr. Demo', 'overdue')">
                <i class="fas fa-bell"></i>
                <span class="notification-badge">0</span>
            </button>
        </div>
        
        <div class="user-profile" style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <img src="<?= UPLOADS_URL ?>/profile_photos/<?= $_SESSION[SESSION_NAME]['foto'] ?? 'default.png' ?>" 
                 alt="Perfil" 
                 style="width:40px;height:40px;border-radius:50%;border:2px solid var(--primary-medical);">
            <span style="font-weight:600;"><?= $_SESSION[SESSION_NAME]['nombres'] ?></span>
            <i class="fas fa-chevron-down" style="font-size:12px;color:var(--text-secondary);"></i>
        </div>
    </div>
</header>
<?php endif; ?>