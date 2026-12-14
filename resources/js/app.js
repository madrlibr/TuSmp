import './bootstrap';

import Alpine from 'alpinejs';
import { initScanKamera } from './scan-kamera';
import Swal from 'sweetalert2';

window.Alpine = Alpine;
window.Swal = Swal;
window.ScanKamera = { init: initScanKamera };

window.Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3200,
    timerProgressBar: true,
    width: 'auto',
    padding: '0.65rem 0.9rem',
    showClass: {
        popup: 'tu-toast-show',
    },
    hideClass: {
        popup: 'tu-toast-hide',
    },
    customClass: {
        popup: 'rounded-xl shadow-lg border border-slate-200/80 text-sm font-medium',
        title: 'text-xs sm:text-sm font-medium text-slate-800',
        timerProgressBar: 'bg-blue-800',
    },
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

window.showToast = function (icon, title) {
    if (!title) {
        return;
    }

    window.Toast.fire({
        icon,
        title,
    });
};

Alpine.start();
