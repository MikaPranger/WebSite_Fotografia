<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_login();

$user_id = (int) $_SESSION['user_id'];

if (e_post()) {
    csrf_verificar();
    $acao = $_POST['acao'] ?? '';

    // Atualizar dados pessoais
    if ($acao === 'atualizar') {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = preg_replace('/\s+/', '', $_POST['telefone'] ?? '');

        $stmt = $con->prepare("SELECT id FROM contas_utilizador WHERE email = ? AND id <> ?");
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        $emailEmUso = $stmt->get_result()->num_rows > 0;

        if ($nome === '') {
            flash('erro', 'O nome não pode ficar vazio.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('erro', 'Email inválido.');
        } elseif ($emailEmUso) {
            flash('erro', 'Esse email já pertence a outra conta.');
        } elseif ($telefone !== '' && !telefone_valido($telefone)) {
            flash('erro', 'O telefone deve ter 9 dígitos.');
        } else {
            $telefone = $telefone === '' ? null : $telefone;
            $stmt = $con->prepare("UPDATE contas_utilizador SET nome = ?, email = ?, telefone = ? WHERE id = ?");
            $stmt->bind_param("sssi", $nome, $email, $telefone, $user_id);
            $stmt->execute();
            $_SESSION['user_nome'] = $nome;
            $_SESSION['user_email'] = $email;
            flash('sucesso', 'Dados atualizados com sucesso!');
        }
    }

    // Alterar palavra-passe
    if ($acao === 'alterar_pass') {
        $atual = $_POST['pass_atual'] ?? '';
        $nova = $_POST['nova_pass'] ?? '';
        $nova2 = $_POST['nova_pass2'] ?? '';

        $stmt = $con->prepare("SELECT password FROM contas_utilizador WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $hashAtual = $stmt->get_result()->fetch_row()[0];

        if (!password_verify($atual, $hashAtual)) {
            flash('erro', 'Palavra-passe atual incorreta.');
        } elseif (strlen($nova) < 8) {
            flash('erro', 'A nova palavra-passe deve ter pelo menos 8 caracteres.');
        } elseif ($nova !== $nova2) {
            flash('erro', 'As novas palavras-passe não coincidem.');
        } else {
            $hash = password_hash($nova, PASSWORD_DEFAULT);
            $stmt = $con->prepare("UPDATE contas_utilizador SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hash, $user_id);
            $stmt->execute();
            flash('sucesso', 'Palavra-passe alterada com sucesso!');
        }
    }

    // Cancelar uma reserva futura do próprio utilizador
    if ($acao === 'cancelar_reserva') {
        $id = (int) ($_POST['reserva_id'] ?? 0);
        $stmt = $con->prepare(
            "UPDATE reservas SET status = 'cancelada'
             WHERE id = ? AND id_conta = ? AND data_reserva > CURDATE() AND status <> 'cancelada'"
        );
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        flash($stmt->affected_rows ? 'sucesso' : 'erro', $stmt->affected_rows ? 'Reserva cancelada.' : 'Não foi possível cancelar essa reserva.');
    }

    // Desativar conta (não apaga os dados, apenas bloqueia o acesso)
    if ($acao === 'desativar') {
        $stmt = $con->prepare("UPDATE contas_utilizador SET ativo = 0 WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $_SESSION = [];
        session_regenerate_id(true);
        flash('sucesso', 'A sua conta foi desativada.');
        redirecionar('Homepage.php');
    }

    redirecionar('pagina_utilizador.php');
}

// Dados do utilizador
$stmt = $con->prepare("SELECT nome, email, telefone, created_at FROM contas_utilizador WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Reservas do utilizador
$stmt = $con->prepare(
    "SELECT r.id, r.data_reserva, TIME_FORMAT(r.horas, '%H:%i') AS hora, r.status, r.detalhes, s.nome AS servico
     FROM reservas r JOIN servicos s ON r.id_servico = s.id
     WHERE r.id_conta = ? AND r.ativo = 1
     ORDER BY r.data_reserva DESC, r.horas DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$reservas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Minha Conta';
$extraCss = ['css/pagina_utilizador.css'];
include __DIR__ . '/includes/header.php';
?>

    <main class="conta-grelha">
        <section class="user-page-box">
            <h2>Os meus dados</h2>
            <p class="conta-desde">Cliente desde <?php echo e(date('d/m/Y', strtotime($user['created_at']))); ?></p>
            <form method="post">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="acao" value="atualizar">
                <label for="nome">Nome</label>
                <input type="text" name="nome" id="nome" maxlength="100" value="<?php echo e($user['nome']); ?>" required>
                <label for="email">Email</label>
                <input type="email" name="email" id="email" value="<?php echo e($user['email']); ?>" required>
                <label for="telefone">Telefone</label>
                <input type="tel" name="telefone" id="telefone" pattern="\d{9}" maxlength="9" inputmode="numeric" value="<?php echo e($user['telefone']); ?>">
                <button type="submit">Guardar alterações</button>
            </form>

            <hr>
            <form method="post">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="acao" value="alterar_pass">
                <label for="pass_atual">Alterar palavra-passe</label>
                <input type="password" name="pass_atual" id="pass_atual" placeholder="Palavra-passe atual" autocomplete="current-password" required>
                <input type="password" name="nova_pass" placeholder="Nova palavra-passe (mín. 8 caracteres)" minlength="8" autocomplete="new-password" required>
                <input type="password" name="nova_pass2" placeholder="Confirmar nova palavra-passe" minlength="8" autocomplete="new-password" required>
                <button type="submit">Alterar palavra-passe</button>
            </form>

            <hr>
            <form method="post" onsubmit="return confirm('Tem a certeza que quer desativar a sua conta? Deixará de conseguir fazer login.');">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="acao" value="desativar">
                <button type="submit" class="danger">Desativar conta</button>
            </form>
        </section>

        <section class="user-page-box">
            <h2>As minhas reservas</h2>
            <?php if (!$reservas): ?>
                <p>Ainda não tem reservas.</p>
                <a href="Reservar.php" class="btn">Fazer uma reserva</a>
            <?php else: ?>
                <ul class="minhas-reservas">
                    <?php foreach ($reservas as $r):
                        $futura = $r['data_reserva'] > date('Y-m-d'); ?>
                        <li class="<?php echo $futura ? '' : 'passada'; ?>">
                            <div>
                                <strong><?php echo e(date('d/m/Y', strtotime($r['data_reserva']))); ?> às <?php echo e($r['hora']); ?></strong>
                                <span class="estado estado-<?php echo e($r['status']); ?>"><?php echo e($r['status']); ?></span><br>
                                <?php echo e($r['servico']); ?>
                                <?php if ($r['detalhes']): ?><br><small><?php echo e($r['detalhes']); ?></small><?php endif; ?>
                            </div>
                            <?php if ($futura && $r['status'] !== 'cancelada'): ?>
                                <form method="post" onsubmit="return confirm('Cancelar esta reserva?');">
                                    <?php echo csrf_campo(); ?>
                                    <input type="hidden" name="acao" value="cancelar_reserva">
                                    <input type="hidden" name="reserva_id" value="<?php echo (int) $r['id']; ?>">
                                    <button type="submit" class="btn btn-perigo btn-pequeno">Cancelar</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="Reservar.php" class="btn">Nova reserva</a>
            <?php endif; ?>
        </section>
    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
