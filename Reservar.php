<?php
require_once __DIR__ . '/includes/bootstrap.php';

$horas = horas_disponiveis();
$hoje = date('Y-m-d');

// Serviços ativos (para o formulário)
$servicos = $con->query("SELECT id, nome, preco FROM servicos WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$idsServicos = array_map('intval', array_column($servicos, 'id'));

/* ---------- Processar nova reserva ---------- */
if (e_post()) {
    csrf_verificar();
    if (!esta_logado()) {
        $_SESSION['depois_login'] = 'Reservar.php';
        flash('erro', 'Faça login para reservar.');
        redirecionar('Login.php');
    }

    $data = $_POST['data'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $servico = (int) ($_POST['servico'] ?? 0);
    $detalhes = trim($_POST['detalhes'] ?? '');
    $dataObj = DateTime::createFromFormat('Y-m-d', $data);

    $erro = '';
    if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
        $erro = 'Data inválida.';
    } elseif ($data <= $hoje) {
        $erro = 'Só é possível reservar a partir de amanhã.';
    } elseif ($data > date('Y-m-d', strtotime('+1 year'))) {
        $erro = 'Só é possível reservar até um ano de antecedência.';
    } elseif (!in_array($hora, $horas, true)) {
        $erro = 'Hora inválida.';
    } elseif (!in_array($servico, $idsServicos, true)) {
        $erro = 'Escolha um serviço válido.';
    } elseif (mb_strlen($detalhes) > 500) {
        $erro = 'Os detalhes não podem ter mais de 500 caracteres.';
    } else {
        // Verifica (no servidor) se a hora ainda está livre
        $stmt = $con->prepare(
            "SELECT COUNT(*) FROM reservas
             WHERE data_reserva = ? AND horas = ? AND ativo = 1 AND status IN ('pendente', 'confirmada')"
        );
        $horaCompleta = $hora . ':00';
        $stmt->bind_param("ss", $data, $horaCompleta);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()[0] > 0) {
            $erro = 'Essa hora acabou de ser reservada. Escolha outra, por favor.';
        }
    }

    if ($erro) {
        flash('erro', $erro);
    } else {
        $stmt = $con->prepare(
            "INSERT INTO reservas (id_conta, id_servico, data_reserva, horas, detalhes, status)
             VALUES (?, ?, ?, ?, ?, 'pendente')"
        );
        $stmt->bind_param("iisss", $_SESSION['user_id'], $servico, $data, $hora, $detalhes);
        $stmt->execute();
        flash('sucesso', 'Reserva efetuada! Fica pendente até ser confirmada.');
    }
    redirecionar('Reservar.php');
}

/* ---------- Dados para o calendário ---------- */

// Horas ocupadas por qualquer cliente (sem dados pessoais)
$ocupados = [];
$stmt = $con->prepare(
    "SELECT data_reserva, TIME_FORMAT(horas, '%H:%i') AS hora FROM reservas
     WHERE data_reserva > ? AND ativo = 1 AND status IN ('pendente', 'confirmada')"
);
$stmt->bind_param("s", $hoje);
$stmt->execute();
foreach ($stmt->get_result() as $r) {
    $ocupados[$r['data_reserva']][] = $r['hora'];
}

// Reservas do próprio utilizador (ou todas, se for admin)
$minhas = [];
if (esta_logado()) {
    $sql = "SELECT r.data_reserva, TIME_FORMAT(r.horas, '%H:%i') AS hora, r.status, s.nome AS servico, c.nome AS cliente
            FROM reservas r
            JOIN servicos s ON r.id_servico = s.id
            JOIN contas_utilizador c ON r.id_conta = c.id
            WHERE r.ativo = 1";
    if (e_admin()) {
        $stmt = $con->prepare($sql . " ORDER BY r.horas");
    } else {
        $stmt = $con->prepare($sql . " AND r.id_conta = ? ORDER BY r.horas");
        $stmt->bind_param("i", $_SESSION['user_id']);
    }
    $stmt->execute();
    foreach ($stmt->get_result() as $r) {
        $item = ['hora' => $r['hora'], 'status' => $r['status'], 'servico' => $r['servico']];
        if (e_admin()) $item['cliente'] = $r['cliente'];
        $minhas[$r['data_reserva']][] = $item;
    }
}

$configCalendario = [
    'logado'   => esta_logado(),
    'admin'    => e_admin(),
    'hoje'     => $hoje,
    'horas'    => $horas,
    'ocupados' => $ocupados,
    'minhas'   => $minhas,
];

$servicoPreSelecionado = (int) ($_GET['servico'] ?? 0);

$pageTitle = 'Reservar';
$extraCss = ['css/calendario.css'];
$extraJs = ['js/calendar.js'];
$headExtra = '<script>window.calendarioConfig = ' . json_encode($configCalendario, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) . ';</script>';
include __DIR__ . '/includes/header.php';
?>

    <main class="calendar-container">
        <div class="calendar-box">
            <h1 class="calendar-titulo">Reservar uma sessão</h1>
            <p class="calendar-ajuda">
                Escolha um dia disponível no calendário e depois a hora.
                <?php if (!esta_logado()): ?>
                    <br>Para reservar, <a href="Login.php">faça login</a> ou <a href="Registar.php">crie uma conta</a>.
                <?php endif; ?>
            </p>

            <div class="calendar-header">
                <button type="button" id="prevMonth" aria-label="Mês anterior">&lsaquo;</button>
                <span id="monthYear" aria-live="polite"></span>
                <button type="button" id="nextMonth" aria-label="Mês seguinte">&rsaquo;</button>
            </div>
            <table class="calendar-table">
                <thead>
                    <tr><th>Dom</th><th>Seg</th><th>Ter</th><th>Qua</th><th>Qui</th><th>Sex</th><th>Sáb</th></tr>
                </thead>
                <tbody id="calendarBody"></tbody>
            </table>

            <ul class="calendar-legenda">
                <li><span class="leg leg-livre"></span> Disponível</li>
                <li><span class="leg leg-parcial"></span> Algumas horas ocupadas</li>
                <li><span class="leg leg-lotado"></span> Indisponível</li>
                <?php if (esta_logado()): ?>
                    <li><span class="leg leg-minha"></span> <?php echo e_admin() ? 'Tem reservas' : 'As suas reservas'; ?></li>
                <?php endif; ?>
            </ul>
        </div>
    </main>

    <!-- Escolher a hora -->
    <div class="modal-bg" id="hora-popup">
        <div class="modal-caixa">
            <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
            <h3 id="hora-popup-titulo">Escolha a hora</h3>
            <div id="reservas-do-dia"></div>
            <div id="horas-lista" class="horas-lista"></div>
        </div>
    </div>

    <!-- Confirmar a reserva -->
    <div class="modal-bg" id="reserva-modal">
        <div class="modal-caixa">
            <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
            <h3>Confirmar reserva</h3>
            <p class="reserva-resumo">
                <strong>Cliente:</strong> <?php echo e($_SESSION['user_nome'] ?? ''); ?><br>
                <strong>Data:</strong> <span id="resumoData"></span><br>
                <strong>Hora:</strong> <span id="resumoHora"></span>
            </p>
            <form id="formReserva" method="post">
                <?php echo csrf_campo(); ?>
                <input type="hidden" id="dataReserva" name="data">
                <input type="hidden" id="horaReserva" name="hora">
                <label for="servicoReserva">Serviço</label>
                <select id="servicoReserva" name="servico" required>
                    <option value="">Selecione um serviço</option>
                    <?php foreach ($servicos as $s): ?>
                        <option value="<?php echo (int) $s['id']; ?>"<?php if ($servicoPreSelecionado === (int) $s['id']) echo ' selected'; ?>><?php echo e($s['nome']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="detalhesReserva">Detalhes (opcional)</label>
                <textarea id="detalhesReserva" name="detalhes" rows="3" maxlength="500" placeholder="Local, número de pessoas, ideias para a sessão…"></textarea>
                <button type="submit" class="btn" style="margin-top:16px;width:100%;">Reservar</button>
            </form>
        </div>
    </div>

    <!-- Login necessário -->
    <div class="modal-bg" id="login-modal">
        <div class="modal-caixa" style="text-align:center;">
            <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
            <h3>Login necessário</h3>
            <p>Para fazer uma reserva tem de iniciar sessão.</p>
            <p>
                <a href="Login.php" class="btn">Fazer login</a>
                <a href="Registar.php" class="btn btn-secundario">Criar conta</a>
            </p>
        </div>
    </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
