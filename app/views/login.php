<div class="login-container">
    <div class="login-box">
        <div class="login-header">
            <i class="fas fa-user-md"></i>
            <h1>System_Doc</h1>
            <p>Sistema de Gestión Clínica</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="POST" action="<?= BASE_URL ?>/auth/login">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Usuario o Email</label>
                <input type="text" name="username" required class="form-control" placeholder="Ingrese su usuario">
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Contraseña</label>
                <input type="password" name="password" required class="form-control" placeholder="Ingrese su contraseña">
            </div>
            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </button>
        </form>
        
        <div class="login-footer">
            <p>¿Olvidó su contraseña? Contacte al administrador</p>
        </div>
    </div>
</div>