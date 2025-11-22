// =====================================================
// SYSTEM_DOC - TOAST NOTIFICATIONS
// =====================================================

class ToastSystem {
    constructor() {
        this.container = document.createElement('div');
        this.container.className = 'toast-container';
        document.body.appendChild(this.container);
        this.queue = [];
        this.isShowing = false;
    }

    // Crear toast
    createToast(type, title, message, duration = 5000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        const iconMap = {
            success: 'fas fa-check-circle',
            warning: 'fas fa-exclamation-triangle',
            error: 'fas fa-times-circle'
        };
        
        toast.innerHTML = `
            <div class="toast-icon">
                <i class="${iconMap[type]}"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">${title}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        return toast;
    }

    // Mostrar toast
    show(type, title, message, duration = 5000) {
        const toast = this.createToast(type, title, message, duration);
        this.container.appendChild(toast);
        
        // Auto-cerrar
        setTimeout(() => {
            if (toast.parentElement) {
                toast.style.animation = 'slideOutRight 0.4s forwards';
                setTimeout(() => toast.remove(), 400);
            }
        }, duration);
    }

    // Notificación de pago pendiente
    showPaymentNotification(doctorName, status) {
        const messages = {
            pending: {
                title: 'Pago Pendiente',
                message: `Dr. ${doctorName} tiene un pago pendiente este mes`
            },
            overdue: {
                title: 'Pago Atrasado',
                message: `Dr. ${doctorName} tiene 1+ día de atraso. ¿Notificar o bloquear?`
            }
        };
        
        this.show('warning', messages[status].title, messages[status].message, 8000);
    }

    // Notificación de éxito
    showSuccess(title, message) {
        this.show('success', title, message, 4000);
    }

    // Notificación de error
    showError(title, message) {
        this.show('error', title, message, 6000);
    }
}

// Inicializar sistema de toasts
const toastSystem = new ToastSystem();

// Animación de salida
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }
`;
document.head.appendChild(style);

// Funciones globales para usar en HTML
function showPaymentNotification(doctorName, status) {
    toastSystem.showPaymentNotification(doctorName, status);
}

function showSuccess(title, message) {
    toastSystem.showSuccess(title, message);
}

function showError(title, message) {
    toastSystem.showError(title, message);
}