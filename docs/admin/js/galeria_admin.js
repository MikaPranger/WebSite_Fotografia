// galeria_admin.js — arrastar e largar para ordenar a galeria / slideshow

document.addEventListener('DOMContentLoaded', function () {
    const lista = document.getElementById('lista-galeria');
    if (!lista) return;

    function atualizarPosicoes() {
        lista.querySelectorAll('.slide-card').forEach(function (card, i) {
            const pos = card.querySelector('.pos');
            if (pos) pos.textContent = i + 1;
        });
    }

    let arrastado = null;
    lista.querySelectorAll('.slide-card').forEach(function (card) {
        card.addEventListener('dragstart', function (e) {
            arrastado = card;
            card.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });
        card.addEventListener('dragend', function () {
            card.classList.remove('dragging');
            arrastado = null;
            atualizarPosicoes();
        });
        card.addEventListener('dragover', function (e) {
            e.preventDefault();
            if (!arrastado || arrastado === card) return;
            const r = card.getBoundingClientRect();
            const depois = (e.clientX - r.left) > r.width / 2;
            lista.insertBefore(arrastado, depois ? card.nextSibling : card);
        });
    });

    // Destaque visual dos cartões marcados para o slideshow
    lista.querySelectorAll('.chk-mostrar').forEach(function (chk) {
        chk.addEventListener('change', function () {
            chk.closest('.slide-card').classList.toggle('selected', chk.checked);
        });
    });

    atualizarPosicoes();
});
