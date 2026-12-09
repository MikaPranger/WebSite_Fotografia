// calendar.js — calendário da página de reservas
// Os dados vêm do PHP em window.calendarioConfig

document.addEventListener('DOMContentLoaded', function () {
    const cfg = window.calendarioConfig;
    if (!cfg) return;

    const MESES = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho',
        'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

    const corpo = document.getElementById('calendarBody');
    const titulo = document.getElementById('monthYear');
    const btnAnterior = document.getElementById('prevMonth');
    const btnSeguinte = document.getElementById('nextMonth');

    const hoje = new Date(cfg.hoje + 'T00:00:00');
    const limite = new Date(hoje.getFullYear() + 1, hoje.getMonth(), hoje.getDate());
    let mes = hoje.getMonth();
    let ano = hoje.getFullYear();

    function doisDigitos(n) { return String(n).padStart(2, '0'); }
    function dataISO(a, m, d) { return a + '-' + doisDigitos(m + 1) + '-' + doisDigitos(d); }
    function dataPT(iso) { const p = iso.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }

    function textoSeguro(t) {
        const div = document.createElement('div');
        div.textContent = t == null ? '' : t;
        return div.innerHTML;
    }

    function desenhar() {
        titulo.textContent = MESES[mes] + ' ' + ano;
        corpo.innerHTML = '';

        // Não deixa recuar para antes do mês atual nem avançar mais de 12 meses
        btnAnterior.disabled = (ano === hoje.getFullYear() && mes === hoje.getMonth());
        btnSeguinte.disabled = (ano === limite.getFullYear() && mes === limite.getMonth());

        const primeiroDia = new Date(ano, mes, 1).getDay();
        const diasNoMes = new Date(ano, mes + 1, 0).getDate();
        let dia = 1;

        for (let semana = 0; semana < 6 && dia <= diasNoMes; semana++) {
            const linha = document.createElement('tr');
            for (let d = 0; d < 7; d++) {
                const celula = document.createElement('td');
                if ((semana === 0 && d < primeiroDia) || dia > diasNoMes) {
                    celula.className = 'vazio';
                } else {
                    preencherDia(celula, dia);
                    dia++;
                }
                linha.appendChild(celula);
            }
            corpo.appendChild(linha);
        }
    }

    function preencherDia(celula, dia) {
        const iso = dataISO(ano, mes, dia);
        const data = new Date(ano, mes, dia);
        const ocupadas = cfg.ocupados[iso] || [];
        const minhas = cfg.minhas[iso] || [];
        const passado = data <= hoje || data > limite;
        const lotado = ocupadas.length >= cfg.horas.length;

        celula.className = 'calendar-day';
        celula.innerHTML = '<span class="dia-numero">' + dia + '</span>';

        if (minhas.length) {
            const badge = document.createElement('span');
            badge.className = 'dia-badge';
            badge.textContent = minhas.length + (minhas.length > 1 ? ' reservas' : ' reserva');
            celula.appendChild(badge);
            celula.classList.add('tem-minhas');
        }

        if (passado) {
            celula.classList.add('indisponivel');
            // Dias passados com reservas continuam clicáveis (para consultar)
            if (minhas.length) {
                celula.classList.add('clicavel');
                celula.tabIndex = 0;
                ligar(celula, function () { abrirDia(iso, true); });
            }
            return;
        }

        if (lotado) celula.classList.add('lotado');
        else if (ocupadas.length) celula.classList.add('parcial');
        else celula.classList.add('livre');

        celula.classList.add('clicavel');
        celula.tabIndex = 0;
        celula.setAttribute('role', 'button');
        celula.setAttribute('aria-label', dia + ' de ' + MESES[mes] + (lotado ? ', sem horas disponíveis' : ''));
        ligar(celula, function () {
            if (!cfg.logado) { abrirModal('login-modal'); return; }
            abrirDia(iso, false);
        });
    }

    function ligar(celula, fn) {
        celula.addEventListener('click', fn);
        celula.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fn(); }
        });
    }

    // Janela do dia: lista de reservas desse dia + botões de horas
    function abrirDia(iso, soConsulta) {
        const ocupadas = cfg.ocupados[iso] || [];
        const minhas = cfg.minhas[iso] || [];

        document.getElementById('hora-popup-titulo').textContent =
            (soConsulta ? 'Reservas de ' : 'Escolha a hora — ') + dataPT(iso);

        let html = '';
        if (minhas.length) {
            html += '<h4>' + (cfg.admin ? 'Reservas neste dia' : 'As suas reservas neste dia') + '</h4><ul class="lista-reservas">';
            minhas.forEach(function (r) {
                html += '<li><strong>' + textoSeguro(r.hora) + '</strong> — ' + textoSeguro(r.servico) +
                    (r.cliente ? ' (' + textoSeguro(r.cliente) + ')' : '') +
                    ' <span class="estado estado-' + textoSeguro(r.status) + '">' + textoSeguro(r.status) + '</span></li>';
            });
            html += '</ul>';
        }
        document.getElementById('reservas-do-dia').innerHTML = html;

        const lista = document.getElementById('horas-lista');
        lista.innerHTML = '';
        if (!soConsulta) {
            cfg.horas.forEach(function (hora) {
                const ocupada = ocupadas.indexOf(hora) !== -1;
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'hora-btn' + (ocupada ? ' ocupada' : '');
                b.textContent = hora;
                b.disabled = ocupada;
                b.title = ocupada ? 'Hora já reservada' : 'Reservar às ' + hora;
                b.addEventListener('click', function () {
                    fecharModal('hora-popup');
                    abrirReserva(iso, hora);
                });
                lista.appendChild(b);
            });
        }
        abrirModal('hora-popup');
    }

    function abrirReserva(iso, hora) {
        document.getElementById('dataReserva').value = iso;
        document.getElementById('horaReserva').value = hora;
        document.getElementById('resumoData').textContent = dataPT(iso);
        document.getElementById('resumoHora').textContent = hora;
        abrirModal('reserva-modal');
    }

    btnAnterior.addEventListener('click', function () {
        mes--;
        if (mes < 0) { mes = 11; ano--; }
        desenhar();
    });
    btnSeguinte.addEventListener('click', function () {
        mes++;
        if (mes > 11) { mes = 0; ano++; }
        desenhar();
    });

    desenhar();
});
