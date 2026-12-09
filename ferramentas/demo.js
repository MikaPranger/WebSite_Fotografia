// demo.js — só existe na versão estática (GitHub Pages).
// Mostra a faixa "demonstração" e trava formulários e ações que precisam do servidor PHP.
(function () {
    'use strict';

    var script = document.currentScript;
    var base = (script && script.getAttribute('data-base')) || '';
    // visitante | vista-admin (site público como administrador) | backoffice
    var vista = (script && script.getAttribute('data-vista')) || 'visitante';

    var css = document.createElement('style');
    css.textContent =
        '.demo-faixa{position:fixed;left:50%;bottom:14px;transform:translateX(-50%);z-index:9999;' +
        'background:rgba(20,20,20,.92);color:#fff;font:14px/1.4 Muli,Arial,sans-serif;padding:10px 16px;' +
        'border-radius:999px;box-shadow:0 4px 18px rgba(0,0,0,.3);display:flex;gap:12px;align-items:center;' +
        'max-width:calc(100% - 24px);flex-wrap:wrap;justify-content:center;text-align:center}' +
        '.demo-faixa a{color:#ffd27a;font-weight:bold;text-decoration:none}' +
        '.demo-faixa button{background:none;border:0;color:#bbb;font-size:18px;cursor:pointer;line-height:1}' +
        '.demo-fundo{position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:10000;display:flex;' +
        'align-items:center;justify-content:center;padding:16px}' +
        '.demo-caixa{background:#fff;color:#222;max-width:440px;width:100%;border-radius:12px;padding:26px 24px;' +
        'font:15px/1.55 Muli,Arial,sans-serif;box-shadow:0 10px 40px rgba(0,0,0,.35);text-align:center}' +
        '.demo-caixa h3{margin:0 0 10px;font-size:20px;letter-spacing:.5px}' +
        '.demo-caixa p{margin:0 0 14px}' +
        '.demo-caixa .demo-links{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-bottom:6px}' +
        '.demo-caixa .demo-links a,.demo-caixa button{display:inline-block;padding:9px 16px;border-radius:6px;' +
        'border:0;font:inherit;cursor:pointer;text-decoration:none}' +
        '.demo-caixa .demo-links a{background:#2b7bb9;color:#fff}' +
        '.demo-caixa button{background:#e5e5e5;color:#222;margin-top:8px}';
    document.head.appendChild(css);

    // ---------- faixa fixa ----------
    var faixa = document.createElement('div');
    faixa.className = 'demo-faixa';
    var FECHAR = '<button type="button" aria-label="Fechar">×</button>';
    if (vista === 'backoffice') {
        faixa.innerHTML = '<span>Back-office em <strong>modo demonstração</strong> (dados fictícios)</span>' +
            '<a href="../vista-admin/index.html">Ver o site como admin</a>' +
            '<a href="../index.html">Ver como visitante</a>' + FECHAR;
    } else if (vista === 'vista-admin') {
        faixa.innerHTML = '<span>Demo — a ver o site <strong>como administrador</strong></span>' +
            '<a href="admin/index.html">Back-office</a>' +
            '<a href="index.html">Ver como visitante</a>' + FECHAR;
    } else {
        faixa.innerHTML = '<span>Versão de <strong>demonstração</strong> — os formulários estão desativados</span>' +
            '<a href="vista-admin/index.html">Ver como administrador</a>' +
            '<a href="admin/index.html">Back-office</a>' + FECHAR;
    }
    faixa.querySelector('button').addEventListener('click', function () { faixa.remove(); });
    document.body.appendChild(faixa);

    // ---------- janela de aviso ----------
    function aviso(titulo, texto, links) {
        var fundo = document.createElement('div');
        fundo.className = 'demo-fundo';
        var html = '<div class="demo-caixa" role="dialog" aria-modal="true"><h3>' + titulo + '</h3><p>' + texto + '</p>';
        if (links && links.length) {
            html += '<div class="demo-links">';
            links.forEach(function (l) { html += '<a href="' + base + l[1] + '">' + l[0] + '</a>'; });
            html += '</div>';
        }
        html += '<button type="button">Fechar</button></div>';
        fundo.innerHTML = html;
        function fechar() { fundo.remove(); document.removeEventListener('keydown', esc); }
        function esc(e) { if (e.key === 'Escape') fechar(); }
        fundo.addEventListener('click', function (e) { if (e.target === fundo) fechar(); });
        fundo.querySelector('button').addEventListener('click', fechar);
        document.addEventListener('keydown', esc);
        document.body.appendChild(fundo);
        fundo.querySelector('button').focus();
    }

    var TEXTO_SERVIDOR = 'Esta é uma versão estática do site, feita só para visualização. ' +
        'No site completo (PHP + MySQL) esta ação funciona e fica guardada na base de dados.';

    // fecha qualquer modal do site que esteja aberto
    function fecharModaisDoSite() {
        document.querySelectorAll('.modal-bg').forEach(function (m) {
            if (typeof window.fecharModal === 'function') window.fecharModal(m);
            else m.style.display = 'none';
        });
    }

    // ---------- formulários ----------
    document.addEventListener('submit', function (e) {
        var form = e.target;
        e.preventDefault();
        e.stopPropagation();

        if (form.querySelector('input[type="password"]') && /login/i.test(location.pathname)) {
            aviso('Login de demonstração',
                'Na demo não é preciso fazer login. Escolha como quer ver o site:',
                [['Área de cliente', 'minha-conta.html'],
                 ['Site como administrador', 'vista-admin/index.html'],
                 ['Back-office', 'admin/index.html']]);
            return;
        }
        if (form.id === 'formReserva') {
            fecharModaisDoSite();
            aviso('Reserva simulada ✔',
                'No site real a reserva ficava guardada como <strong>pendente</strong> e aparecia ' +
                'no back-office para a fotógrafa confirmar.',
                [['Ver reservas no back-office', 'admin/reservas.html']]);
            return;
        }
        fecharModaisDoSite();
        aviso('Modo demonstração', TEXTO_SERVIDOR);
    }, true);

    // ---------- links para páginas que só existem no servidor ----------
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href="#demo"]');
        if (!a) return;
        e.preventDefault();
        aviso('Modo demonstração', TEXTO_SERVIDOR);
    }, true);

    // ---------- reservar.html?servico=N pré-seleciona o serviço ----------
    var m = location.search.match(/servico=(\d+)/);
    var sel = document.querySelector('#formReserva select[name="servico"]');
    if (m && sel) sel.value = m[1];
})();
