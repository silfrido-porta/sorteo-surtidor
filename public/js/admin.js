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

    // Evita doble envío en cualquier formulario del panel.
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('button[type=submit]');
            if (btn) setTimeout(function () { btn.disabled = true; }, 0);
        });
    });
})();
