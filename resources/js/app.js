import './bootstrap';
import Swal from 'sweetalert2';

window.Swal = Swal;

import { Html5Qrcode, Html5QrcodeScanner } from "html5-qrcode";
window.Html5Qrcode = Html5Qrcode;
window.Html5QrcodeScanner = Html5QrcodeScanner;

// Global listener for Livewire->SweetAlert events
window.addEventListener('swal:alert', event => {
    Swal.fire({
        icon: event.detail.type,
        title: event.detail.title,
        html: event.detail.text,
        confirmButtonColor: '#3b82f6'
    });
});
