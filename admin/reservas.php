<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

$estadosValidos = ['pendente', 'confirmada', 'cancelada'];

// Ações rápidas: confirmar, cancelar, arquivar
if (e_post()) {
    csrf_verificar();
    $id = (int) ($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if (in_array($acao, ['confirmada', 'cancelada', 'pendente'], true)) {
        $stmt = $con->prepare("UPDATE reservas SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $acao, $id);
        $stmt->execute();
        flash('sucesso', 'Reserva marcada como ' . $acao . '.');
    } elseif ($acao === 'arquivar') {
        $stmt = $con->prepare("UPDATE reservas SET ativo = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('sucesso', 'Reserva arquivada.');
    }
    redirecionar('reservas.php?' . ($_POST['voltar_query'] ?? ''));
}

/* ---------- Filtros ---------- */
$q = trim($_GET['q'] ?? '');
$estado = in_array($_GET['estado'] ?? '', $estadosValidos, true) ? $_GET['estado'] : '';
$periodo = in_array($_GET['periodo'] ?? '', ['futuras', 'passadas', 'todas'], true) ? $_GET['periodo'] : 'futuras';
$verArquivadas = isset($_GET['arquivadas']);

$where = [$verArquivadas ? 'r.ativo = 0' : 'r.ativo = 1'];
$tipos = '';
$params = [];
if ($q !== '') {
    $where[] = '(c.nome LIKE ? OR c.email LIKE ? OR s.nome LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
    $tipos .= 'sss';
}
if ($estado !== '') {
    $where[] = 'r.status = ?';
    $params[] = $estado;
    $tipos .= 's';
}
if ($periodo === 'futuras') $where[] = 'r.data_reserva >= CURDATE()';
if ($periodo === 'passadas') $where[] = 'r.data_reserva < CURDATE()';

$sql = "SELECT r.id, r.data_reserva, TIME_FORMAT(r.horas, '%H:%i') AS hora, r.status, r.detalhes, r.ativo,
               c.nome AS cliente, c.email, c.telefone, s.nome AS servico
        FROM reservas r
        JOIN contas_utilizador c ON r.id_conta = c.id
        JOIN servicos s ON r.id_servico = s.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY r.data_reserva " . ($periodo === 'passadas' ? 'DESC' : 'ASC') . ", r.horas";
$stmt = $con->prepare($sql);
if ($params) $stmt->bind_param($tipos, ...$params);
$stmt->execute();
$reservas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

/* ---------- Calendário do mês ---------- */
$mesParam = $_GET['mes'] ?? date('Y-m');
$inicioMes = DateTime::createFromFormat('!Y-m', $mesParam) ?: new DateTime('first day of this month');
$inicioMes->setTime(0, 0);
$mesAnterior = (clone $inicioMes)->modify('-1 month')->format('Y-m');
$mesSeguinte = (clone $inicioMes)->modify('+1 month')->format('Y-m');
$primeiro = $inicioMes->format('Y-m-01');
$ultimo = $inicioMes->format('Y-m-t');

$stmt = $con->prepare(
    "SELECT r.id, r.data_reserva, TIME_FORMAT(r.horas, '%H:%i') AS hora, r.status, c.nome AS cliente, s.nome AS servico
     FROM reservas r JOIN contas_utilizador c ON r.id_conta = c.id JOIN servicos s ON r.id_servico = s.id
     WHERE r.ativo = 1 AND r.data_reserva BETWEEN ? AND ? ORDER BY r.horas"
);
$stmt->bind_param("ss", $primeiro, $ultimo);
$stmt->execute();
$porDia = [];
foreach ($stmt->get_result() as $r) {
    $porDia[$r['data_reserva']][] = $r;
}
$mesesPT = ['', 'Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

$queryAtual = http_build_query(array_filter(['q' => $q, 'estado' => $estado, 'periodo' => $periodo, 'mes' => $mesParam]));

$pageTitle = 'Reservas';
include __DIR__ . '/includes/admin_header.php';
?>

<div class="barra">
    <form method="get">
        <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Cliente, email ou serviço">
        <select name="estado">
            <option value="">Todos os estados</option>
            <?php foreach ($estadosValidos as $es): ?>
                <option value="<?php echo $es; ?>" <?php if ($estado === $es) echo 'selected'; ?>><?php echo ucfirst($es); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="periodo">
            <option value="futuras" <?php if ($periodo === 'futuras') echo 'selected'; ?>>Futuras</option>
            <option value="passadas" <?php if ($periodo === 'passadas') echo 'selected'; ?>>Passadas</option>
            <option value="todas" <?php if ($periodo === 'todas') echo 'selected'; ?>>Todas</option>
        </select>
        <label style="display:flex;gap:4px;align-items:center;font-size:.9rem;">
            <input type="checkbox" name="arquivadas" value="1" <?php if ($verArquivadas) echo 'checked'; ?>> Arquivadas
        </label>
        <button type="submit" class="btn">Filtrar</button>
        <a href="reservas.php" class="btn btn-secundario">Limpar</a>
    </form>
</div>

<div class="tabela-wrap" style="margin-bottom:28px;">
    <table class="tabela">
        <tr><th>Data</th><th>Hora</th><th>Cliente</th><th>Serviço</th><th>Detalhes</th><th>Estado</th><th>Ações</th></tr>
        <?php if (!$reservas): ?>
            <tr><td colspan="7" class="vazio">Nenhuma reserva encontrada.</td></tr>
        <?php endif; ?>
        <?php foreach ($reservas as $r): ?>
            <tr class="<?php echo $r['ativo'] ? '' : 'inativo'; ?>">
                <td><?php echo e(date('d/m/Y', strtotime($r['data_reserva']))); ?></td>
                <td><?php echo e($r['hora']); ?></td>
                <td>
                    <?php echo e($r['cliente']); ?><br>
                    <small><a href="mailto:<?php echo e($r['email']); ?>"><?php echo e($r['email']); ?></a><?php if ($r['telefone']) echo ' · ' . e($r['telefone']); ?></small>
                </td>
                <td><?php echo e($r['servico']); ?></td>
                <td><small><?php echo e(mb_strimwidth((string) $r['detalhes'], 0, 60, '…')); ?></small></td>
                <td><span class="etiqueta <?php echo e($r['status']); ?>"><?php echo e($r['status']); ?></span></td>
                <td>
                    <div class="acoes">
                        <?php foreach (['confirmada' => ['Confirmar', 'btn-sucesso'], 'cancelada' => ['Cancelar', 'btn-perigo']] as $novo => [$rotulo, $classe]): ?>
                            <?php if ($r['status'] !== $novo && $r['ativo']): ?>
                                <form method="post">
                                    <?php echo csrf_campo(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
                                    <input type="hidden" name="acao" value="<?php echo $novo; ?>">
                                    <input type="hidden" name="voltar_query" value="<?php echo e($queryAtual); ?>">
                                    <button type="submit" class="btn <?php echo $classe; ?> btn-pequeno"<?php if ($novo === 'cancelada') echo ' data-confirmar="Cancelar esta reserva?"'; ?>><?php echo $rotulo; ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <a href="editar_reserva.php?id=<?php echo (int) $r['id']; ?>" class="btn btn-secundario btn-pequeno">Editar</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<section class="painel">
    <div class="cal-cabecalho">
        <a class="btn btn-secundario btn-pequeno" href="?<?php echo e(http_build_query(['mes' => $mesAnterior] + $_GET)); ?>">‹ Anterior</a>
        <strong><?php echo $mesesPT[(int) $inicioMes->format('n')] . ' ' . $inicioMes->format('Y'); ?></strong>
        <a class="btn btn-secundario btn-pequeno" href="?<?php echo e(http_build_query(['mes' => $mesSeguinte] + $_GET)); ?>">Seguinte ›</a>
    </div>
    <table class="cal">
        <tr><th>Dom</th><th>Seg</th><th>Ter</th><th>Qua</th><th>Qui</th><th>Sex</th><th>Sáb</th></tr>
        <?php
        $diaSemana = (int) $inicioMes->format('w');
        $diasNoMes = (int) $inicioMes->format('t');
        $hoje = date('Y-m-d');
        $dia = 1;
        while ($dia <= $diasNoMes) {
            echo '<tr>';
            for ($col = 0; $col < 7; $col++) {
                if (($dia === 1 && $col < $diaSemana) || $dia > $diasNoMes) {
                    echo '<td class="vazio"></td>';
                    continue;
                }
                $data = $inicioMes->format('Y-m-') . sprintf('%02d', $dia);
                echo '<td' . ($data === $hoje ? ' class="hoje"' : '') . '><span class="dia">' . $dia . '</span>';
                foreach ($porDia[$data] ?? [] as $ev) {
                    echo '<a class="evento ' . e($ev['status']) . '" href="editar_reserva.php?id=' . (int) $ev['id'] . '" title="'
                        . e($ev['hora'] . ' · ' . $ev['servico'] . ' · ' . $ev['cliente'] . ' (' . $ev['status'] . ')') . '">'
                        . e($ev['hora'] . ' ' . $ev['cliente']) . '</a>';
                }
                echo '</td>';
                $dia++;
            }
            echo '</tr>';
        }
        ?>
    </table>
</section>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
