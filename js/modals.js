// modals.js — abrir/fechar janelas modais de forma genérica
//   <button data-abrir-modal="id-do-modal">  abre  <div class="modal-bg" id="id-do-modal">
//   .modal-fechar dentro do modal, clique fora ou tecla Esc fecham-no.

function abrirModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'flex';
        const campo = modal.querySelector('input:not([type=hidden]), select, textarea');
        if (campo) setTimeout(function () { campo.focus(); }, 50);
    }
}

function fecharModal(modal) {
    if (typeof modal === 'string') modal = document.getElementById(modal);
    if (modal) modal.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-abrir-modal]').forEach(function (botao) {
        botao.addEventListener('click', function (e) {
            e.preventDefault();
            abrirModal(botao.dataset.abrirModal);
        });
    });

    document.querySelectorAll('.modal-bg').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal || e.target.closest('.modal-fechar')) fecharModal(modal);
        });
    });
});
