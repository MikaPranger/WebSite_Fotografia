// galeria.js — visualizador de imagens (lightbox)

document.addEventListener('DOMContentLoaded', function () {
    const imagens = window.galeriaImagens || [];
    const lightbox = document.getElementById('lightbox');
    if (!lightbox || !imagens.length) return;

    const img = document.getElementById('lightbox-img');
    const legenda = document.getElementById('lightbox-legenda');
    let atual = 0;

    function mostrar(idx) {
        atual = (idx + imagens.length) % imagens.length;
        img.src = imagens[atual].src;
        img.alt = imagens[atual].titulo || '';
        legenda.textContent = imagens[atual].titulo || '';
    }
    function abrir(idx) {
        mostrar(idx);
        lightbox.hidden = false;
        document.body.style.overflow = 'hidden';
    }
    function fechar() {
        lightbox.hidden = true;
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.galeria-abrir').forEach(function (b) {
        b.addEventListener('click', function () { abrir(parseInt(b.dataset.idx, 10)); });
    });
    lightbox.querySelector('.lightbox-fechar').addEventListener('click', fechar);
    lightbox.querySelector('.lightbox-ant').addEventListener('click', function () { mostrar(atual - 1); });
    lightbox.querySelector('.lightbox-seg').addEventListener('click', function () { mostrar(atual + 1); });
    lightbox.addEventListener('click', function (e) { if (e.target === lightbox) fechar(); });
    document.addEventListener('keydown', function (e) {
        if (lightbox.hidden) return;
        if (e.key === 'Escape') fechar();
        if (e.key === 'ArrowLeft') mostrar(atual - 1);
        if (e.key === 'ArrowRight') mostrar(atual + 1);
    });
});
