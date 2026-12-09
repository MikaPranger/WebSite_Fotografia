<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $con->prepare("SELECT nome, email, telefone, tipo, ativo FROM contas_utilizador WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u) {
    flash('erro', 'Utilizador não encontrado.');
    redirecionar('utilizadores.php');
}

$proprio = ($id === (int) $_SESSION['user_id']);
$erros = [];

if (e_post()) {
    csrf_verificar();
    $u['nome'] = trim($_POST['nome'] ?? '');
    $u['email'] = trim($_POST['email'] ?? '');
    $u['telefone'] = preg_replace('/\s+/', '', $_POST['telefone'] ?? '');
    $u['tipo'] = ($_POST['tipo'] ?? '') === 'admin' ? 'admin' : 'user';
    $u['ativo'] = (int) ($_POST['ativo'] ?? 0) === 1 ? 1 : 0;

    // O admin não pode tirar a si próprio as permissões nem desativar-se
    if ($proprio) {
        $u['tipo'] = 'admin';
        $u['ativo'] = 1;
    }

    if ($u['nome'] === '') $erros[] = 'O nome é obrigatório.';
    if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Email inválido.';
    if ($u['telefone'] !== '' && !telefone_valido($u['telefone'])) $erros[] = 'O telefone deve ter 9 dígitos.';

    $stmt = $con->prepare("SELECT id FROM contas_utilizador WHERE email = ? AND id <> ?");
    $stmt->bind_param("si", $u['email'], $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows) $erros[] = 'Esse email já pertence a outra conta.';

    if (!$erros) {
        $telefone = $u['telefone'] === '' ? null : $u['telefone'];
        $stmt = $con->prepare("UPDATE contas_utilizador SET nome = ?, email = ?, telefone = ?, tipo = ?, ativo = ? WHERE id = ?");
        $stmt->bind_param("ssssii", $u['nome'], $u['email'], $telefone, $u['tipo'], $u['ativo'], $id);
        $stmt->execute();
        if ($proprio) $_SESSION['user_nome'] = $u['nome'];
        flash('sucesso', 'Utilizador atualizado.');
        redirecionar('utilizadores.php');
    }
}

$pageTitle = 'Editar utilizador';
include __DIR__ . '/includes/admin_header.php';
?>

<form method="post" class="form-admin">
    <?php echo csrf_campo(); ?>
    <?php if ($erros): ?>
        <div class="aviso-form erro"><ul><?php foreach ($erros as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
    <?php endif; ?>

    <label for="nome">Nome</label>
    <input type="text" name="nome" id="nome" maxlength="100" value="<?php echo e($u['nome']); ?>" required>

    <label for="email">Email</label>
    <input type="email" name="email" id="email" value="<?php echo e($u['email']); ?>" required>

    <label for="telefone">Telefone</label>
    <input type="tel" name="telefone" id="telefone" value="<?php echo e($u['telefone']); ?>" pattern="\d{9}" maxlength="9" title="9 dígitos">

    <label for="tipo">Tipo de conta</label>
    <select name="tipo" id="tipo" <?php if ($proprio) echo 'disabled'; ?>>
        <option value="user" <?php if ($u['tipo'] === 'user') echo 'selected'; ?>>Cliente</option>
        <option value="admin" <?php if ($u['tipo'] === 'admin') echo 'selected'; ?>>Administrador</option>
    </select>

    <label for="ativo">Estado da conta</label>
    <select name="ativo" id="ativo" <?php if ($proprio) echo 'disabled'; ?>>
        <option value="1" <?php if ($u['ativo']) echo 'selected'; ?>>Ativa</option>
        <option value="0" <?php if (!$u['ativo']) echo 'selected'; ?>>Desativada</option>
    </select>
    <?php if ($proprio): ?><p class="ajuda">Não pode alterar o tipo nem desativar a sua própria conta.</p><?php endif; ?>

    <div class="botoes">
        <button type="submit" class="btn">Guardar alterações</button>
        <a href="utilizadores.php" class="btn btn-secundario">Cancelar</a>
    </div>
</form>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
