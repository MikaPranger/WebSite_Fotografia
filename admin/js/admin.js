// admin.js — comportamento comum do back-office

document.addEventListener('DOMContentLoaded', function () {
    // Menu lateral em ecrãs pequenos
    const btn = document.getElementById('admin-menu-btn');
    const sidebar = document.getElementById('admin-sidebar');
    if (btn && sidebar) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            sidebar.classList.toggle('aberta');
        });
        document.addEventListener('click', function (e) {
            if (!e.target.closest('#admin-sidebar')) sidebar.classList.remove('aberta');
        });
    }

    // Alertas desaparecem sozinhos
    document.querySelectorAll('.alerta').forEach(function (a) {
        setTimeout(function () { a.classList.add('alerta-sair'); }, 4000);
    });

    // Modais: [data-abrir-modal="id"]
    document.querySelectorAll('[data-abrir-modal]').forEach(function (b) {
        b.addEventListener('click', function () {
            const m = document.getElementById(b.dataset.abrirModal);
            if (m) m.style.display = 'flex';
        });
    });
    document.querySelectorAll('.modal-bg').forEach(function (m) {
        m.addEventListener('click', function (e) {
            if (e.target === m || e.target.closest('.modal-fechar')) m.style.display = 'none';
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.querySelectorAll('.modal-bg').forEach(function (m) { m.style.display = 'none'; });
    });

    // Botões com confirmação: <button data-confirmar="Texto?">
    document.querySelectorAll('[data-confirmar]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.dataset.confirmar)) e.preventDefault();
        });
    });
});
