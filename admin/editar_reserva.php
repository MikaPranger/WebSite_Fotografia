<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $con->prepare(
    "SELECT r.id_conta, r.id_servico, r.data_reserva, TIME_FORMAT(r.horas, '%H:%i') AS horas, r.detalhes, r.status, r.ativo, r.criado_em
     FROM reservas r WHERE r.id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
if (!$r) {
    flash('erro', 'Reserva não encontrada.');
    redirecionar('reservas.php');
}

$servicos = $con->query("SELECT id, nome, ativo FROM servicos ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$utilizadores = $con->query("SELECT id, nome, email FROM contas_utilizador ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$horas = horas_disponiveis();
$erros = [];

if (e_post()) {
    csrf_verificar();
    $r['id_conta'] = (int) ($_POST['id_conta'] ?? 0);
    $r['id_servico'] = (int) ($_POST['id_servico'] ?? 0);
    $r['data_reserva'] = $_POST['data_reserva'] ?? '';
    $r['horas'] = $_POST['horas'] ?? '';
    $r['detalhes'] = trim($_POST['detalhes'] ?? '');
    $r['status'] = $_POST['status'] ?? '';
    $r['ativo'] = (int) ($_POST['ativo'] ?? 1) === 1 ? 1 : 0;

    $d = DateTime::createFromFormat('Y-m-d', $r['data_reserva']);
    if (!$d || $d->format('Y-m-d') !== $r['data_reserva']) $erros[] = 'Data inválida.';
    if (!in_array($r['horas'], $horas, true)) $erros[] = 'Hora inválida.';
    if (!in_array($r['status'], ['pendente', 'confirmada', 'cancelada'], true)) $erros[] = 'Estado inválido.';
    if (!in_array($r['id_servico'], array_map('intval', array_column($servicos, 'id')), true)) $erros[] = 'Serviço inválido.';
    if (!in_array($r['id_conta'], array_map('intval', array_column($utilizadores, 'id')), true)) $erros[] = 'Cliente inválido.';

    // Evita marcar duas reservas ativas para a mesma data e hora
    if (!$erros && $r['status'] !== 'cancelada' && $r['ativo']) {
        $hc = $r['horas'] . ':00';
        $stmt = $con->prepare(
            "SELECT COUNT(*) FROM reservas WHERE data_reserva = ? AND horas = ? AND id <> ?
             AND ativo = 1 AND status IN ('pendente', 'confirmada')"
        );
        $stmt->bind_param("ssi", $r['data_reserva'], $hc, $id);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()[0] > 0) $erros[] = 'Já existe outra reserva nessa data e hora.';
    }

    if (!$erros) {
        $stmt = $con->prepare(
            "UPDATE reservas SET id_conta = ?, id_servico = ?, data_reserva = ?, horas = ?, detalhes = ?, status = ?, ativo = ? WHERE id = ?"
        );
        $stmt->bind_param("iissssii", $r['id_conta'], $r['id_servico'], $r['data_reserva'], $r['horas'], $r['detalhes'], $r['status'], $r['ativo'], $id);
        $stmt->execute();
        flash('sucesso', 'Reserva atualizada.');
        redirecionar('reservas.php');
    }
}

$pageTitle = 'Editar reserva #' . $id;
include __DIR__ . '/includes/admin_header.php';
?>

<form method="post" class="form-admin">
    <?php echo csrf_campo(); ?>
    <?php if ($erros): ?>
        <div class="aviso-form erro"><ul><?php foreach ($erros as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
    <?php endif; ?>

    <label for="id_conta">Cliente</label>
    <select name="id_conta" id="id_conta" required>
        <?php foreach ($utilizadores as $u): ?>
            <option value="<?php echo (int) $u['id']; ?>" <?php if ((int) $u['id'] === (int) $r['id_conta']) echo 'selected'; ?>><?php echo e($u['nome'] . ' (' . $u['email'] . ')'); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="id_servico">Serviço</label>
    <select name="id_servico" id="id_servico" required>
        <?php foreach ($servicos as $s): ?>
            <option value="<?php echo (int) $s['id']; ?>" <?php if ((int) $s['id'] === (int) $r['id_servico']) echo 'selected'; ?>><?php echo e($s['nome']) . ($s['ativo'] ? '' : ' (desativado)'); ?></option>
        <?php endforeach; ?>
    </select>

    <label for="data_reserva">Data</label>
    <input type="date" name="data_reserva" id="data_reserva" value="<?php echo e($r['data_reserva']); ?>" required>

    <label for="horas">Hora</label>
    <select name="horas" id="horas" required>
        <?php foreach ($horas as $h): ?>
            <option value="<?php echo $h; ?>" <?php if ($h === $r['horas']) echo 'selected'; ?>><?php echo $h; ?></option>
        <?php endforeach; ?>
        <?php if (!in_array($r['horas'], $horas, true)): ?>
            <option value="<?php echo e($r['horas']); ?>" selected><?php echo e($r['horas']); ?> (fora do horário)</option>
        <?php endif; ?>
    </select>

    <label for="detalhes">Detalhes</label>
    <textarea name="detalhes" id="detalhes" rows="3" maxlength="500"><?php echo e($r['detalhes']); ?></textarea>

    <label for="status">Estado</label>
    <select name="status" id="status" required>
        <?php foreach (['pendente' => 'Pendente', 'confirmada' => 'Confirmada', 'cancelada' => 'Cancelada'] as $v => $t): ?>
            <option value="<?php echo $v; ?>" <?php if ($r['status'] === $v) echo 'selected'; ?>><?php echo $t; ?></option>
        <?php endforeach; ?>
    </select>

    <label for="ativo">Visibilidade</label>
    <select name="ativo" id="ativo">
        <option value="1" <?php if ($r['ativo']) echo 'selected'; ?>>Ativa</option>
        <option value="0" <?php if (!$r['ativo']) echo 'selected'; ?>>Arquivada</option>
    </select>
    <p class="ajuda">Criada em <?php echo e(date('d/m/Y H:i', strtotime($r['criado_em']))); ?></p>

    <div class="botoes">
        <button type="submit" class="btn">Guardar alterações</button>
        <a href="reservas.php" class="btn btn-secundario">Cancelar</a>
    </div>
</form>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
