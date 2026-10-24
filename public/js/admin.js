// Panel: pequeñas ayudas sin dependencias.
(function () {
    // Altura de las barras del gráfico (la política de seguridad no permite estilos en línea).
    document.querySelectorAll('.bar[data-h]').forEach(function (bar) {
        bar.style.height = Math.max(1, Number(bar.getAttribute('data-h'))) + '%';
    });

    // Motivos de rechazo frecuentes: copian el texto al campo.
    document.querySelectorAll('select[data-target]').forEach(function (select) {
        select.addEventListener('change', function () {
            var input = document.getElementById(select.getAttribute('data-target'));
            if (input && select.value) { input.value = select.value; input.focus(); }
        });
    });

    // Botón de imprimir del acta.
    document.querySelectorAll('[data-print]').forEach(function (btn) {
        btn.addEventListener('click', function () { window.print(); });
    });

    // Login: casilla para ver la contraseña que se está escribiendo.
    document.querySelectorAll('[data-show-password]').forEach(function (check) {
        var input = document.getElementById(check.getAttribute('data-show-password'));
        if (!input) return;
        check.closest('label').hidden = false;
        check.addEventListener('change', function () {
            input.type = check.checked ? 'text' : 'password';
        });
        // Al enviar vuelve a ocultarla, para que el navegador no la guarde como texto visible.
        if (input.form) input.form.addEventListener('submit', function () { input.type = 'password'; });
    });

    // Menú de perfil: se cierra al hacer clic afuera o con Escape.
    var dropdowns = document.querySelectorAll('details[data-dropdown]');
    document.addEventListener('click', function (e) {
        dropdowns.forEach(function (d) { if (d.open && !d.contains(e.target)) d.open = false; });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        dropdowns.forEach(function (d) {
            if (d.open) { d.open = false; d.querySelector('summary').focus(); }
        });
    });

    // Evita doble envío en cualquier formulario del panel.
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type=submit]');
            if (btn) setTimeout(function () { btn.disabled = true; }, 0);
        });
    });
})();
