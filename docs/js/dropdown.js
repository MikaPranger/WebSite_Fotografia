// dropdown.js — menu da conta, menu móvel e alertas (usado em todas as páginas)

document.addEventListener('DOMContentLoaded', function () {
    const botaoConta = document.getElementById('login-icon');
    const menuConta = document.getElementById('dropdown-menu');
    const imgConta = document.getElementById('login-img');
    const logado = imgConta && imgConta.dataset.loggedin === '1';

    function fecharMenuConta() {
        if (!menuConta) return;
        menuConta.classList.remove('show');
        if (logado) imgConta.src = 'imagens/user_icon_yesloggedin.png';
    }

    if (botaoConta && menuConta) {
        botaoConta.addEventListener('click', function (event) {
            event.stopPropagation();
            const abrir = !menuConta.classList.contains('show');
            fecharMenuConta();
            if (abrir) {
                menuConta.classList.add('show');
                if (logado) imgConta.src = 'imagens/user_icon_yesloggedin_transparent.png';
            }
        });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('.dropdown')) fecharMenuConta();
        });
    }

    // Menu "hambúrguer" em ecrãs pequenos
    const toggle = document.getElementById('menu-toggle');
    const header = document.querySelector('.site-header');
    if (toggle && header) {
        toggle.addEventListener('click', function () {
            const aberto = header.classList.toggle('nav-aberto');
            toggle.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        });
    }

    // Esconde os alertas automaticamente
    document.querySelectorAll('.alerta').forEach(function (alerta) {
        setTimeout(function () {
            alerta.classList.add('alerta-sair');
        }, 4000);
    });

    // Fecha qualquer janela modal com a tecla Esc
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('.modal-bg').forEach(function (m) {
            m.style.display = 'none';
        });
    });
});
