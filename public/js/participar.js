// Formulario de participación: ayudas mientras se escribe.
(function () {
    var form = document.getElementById('form-participar');
    if (!form) return;

    // Monto: muestra los puntos de miles mientras se escribe (150.000).
    var amount = document.getElementById('amount');
    if (amount) {
        amount.addEventListener('input', function () {
            var digits = amount.value.replace(/\D/g, '').replace(/^0+/, '');
            amount.value = digits ? Number(digits).toLocaleString('es-PY').replace(/,/g, '.') : '';
        });
    }

    // Número de factura: arma el formato 001-001-0000123.
    var invoice = document.getElementById('invoice_number');
    if (invoice) {
        invoice.addEventListener('input', function () {
            var d = invoice.value.replace(/\D/g, '').slice(0, 13);
            var out = d.slice(0, 3);
            if (d.length > 3) out += '-' + d.slice(3, 6);
            if (d.length > 6) out += '-' + d.slice(6);
            invoice.value = out;
        });
    }

    // Cédula: solo números.
    var doc = document.getElementById('document_number');
    if (doc) {
        doc.addEventListener('input', function () {
            doc.value = doc.value.replace(/\D/g, '');
        });
    }

    // Vista previa de la foto y control de tamaño antes de enviar.
    var file = document.getElementById('receipt');
    var preview = document.getElementById('receipt-preview');
    if (file && preview) {
        file.addEventListener('change', function () {
            var f = file.files && file.files[0];
            if (!f) { preview.hidden = true; return; }
            if (f.size > 10 * 1024 * 1024) {
                alert('La foto pesa más de 10 MB. Probá con otra o reducila.');
                file.value = '';
                preview.hidden = true;
                return;
            }
            preview.src = URL.createObjectURL(f);
            preview.hidden = false;
        });
    }

    // Evita el doble envío (doble toque en el celular).
    form.addEventListener('submit', function () {
        var btn = form.querySelector('button[type=submit]');
        if (btn) {
            btn.disabled = true;
            btn.textContent = btn.getAttribute('data-loading-text') || 'Enviando…';
        }
    });

    // Si hay errores, lleva la vista al resumen.
    var errors = document.getElementById('errores');
    if (errors) errors.focus();
})();
