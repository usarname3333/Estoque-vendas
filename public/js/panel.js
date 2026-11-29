(function () {
    // Menu lateral em telas pequenas
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () { sidebar.classList.toggle('open'); });
    }

    // Confirmação via modal: <form data-confirm="Mensagem">
    var modalEl = document.getElementById('confirmModal');
    if (modalEl && window.bootstrap) {
        var modal = new bootstrap.Modal(modalEl);
        var pending = null;

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (form.dataset && form.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                pending = form;
                document.getElementById('confirmMessage').textContent = form.dataset.confirm;
                modal.show();
            }
        });

        document.getElementById('confirmOk').addEventListener('click', function () {
            if (pending) {
                pending.dataset.confirmed = '1';
                modal.hide();
                pending.submit();
            }
        });
    }

    // Evita duplo envio: desabilita botões de submit após o primeiro envio
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !form.matches || !form.matches('form[data-once]')) { return; }
        form.querySelectorAll('button[type=submit]').forEach(function (b) {
            b.disabled = true;
            b.dataset.label = b.innerHTML;
            b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Processando...';
        });
    });
})();
