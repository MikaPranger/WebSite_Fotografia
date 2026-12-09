// slideshow.js — slideshow da página inicial

document.addEventListener('DOMContentLoaded', function () {
    const slides = window.slides || [];
    if (slides.length < 2) return;

    const wrapper = document.getElementById('slideshow-home');
    const titulo = document.getElementById('slide-title');
    const fade = document.getElementById('slide-fade');
    const pontos = document.querySelectorAll('.slide-dot');
    const INTERVALO = 7000;
    let atual = 0;
    let temporizador;

    // Pré-carrega todas as imagens para as transições serem suaves
    slides.forEach(function (s) {
        const img = new Image();
        img.src = s.caminho_imagem;
    });

    function mostrar(idx) {
        atual = (idx + slides.length) % slides.length;
        fade.classList.add('a-trocar');
        titulo.classList.add('a-trocar');
        setTimeout(function () {
            wrapper.style.backgroundImage = "url('" + slides[atual].caminho_imagem + "')";
            titulo.textContent = slides[atual].titulo;
            fade.classList.remove('a-trocar');
            titulo.classList.remove('a-trocar');
        }, 350);
        pontos.forEach(function (p, i) {
            p.classList.toggle('ativo', i === atual);
        });
    }

    function reiniciar() {
        clearInterval(temporizador);
        temporizador = setInterval(function () { mostrar(atual + 1); }, INTERVALO);
    }

    document.getElementById('slide-prev').addEventListener('click', function () { mostrar(atual - 1); reiniciar(); });
    document.getElementById('slide-next').addEventListener('click', function () { mostrar(atual + 1); reiniciar(); });
    pontos.forEach(function (p, i) {
        p.addEventListener('click', function () { mostrar(i); reiniciar(); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') { mostrar(atual - 1); reiniciar(); }
        if (e.key === 'ArrowRight') { mostrar(atual + 1); reiniciar(); }
    });

    reiniciar();
});
