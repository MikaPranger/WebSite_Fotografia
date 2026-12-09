<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $con->prepare("SELECT nome, descricao, preco, ativo FROM servicos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();
if (!$s) {
    flash('erro', 'Serviço não encontrado.');
    redirecionar('servicos.php');
}

$erros = [];
if (e_post()) {
    csrf_verificar();
    $s['nome'] = trim($_POST['nome'] ?? '');
    $s['descricao'] = trim($_POST['descricao'] ?? '');
    $s['preco'] = str_replace(',', '.', trim($_POST['preco'] ?? ''));
    $s['ativo'] = (int) ($_POST['ativo'] ?? 0) === 1 ? 1 : 0;

    if ($s['nome'] === '') $erros[] = 'O nome é obrigatório.';
    if (!is_numeric($s['preco']) || $s['preco'] < 0) $erros[] = 'Preço inválido.';

    if (!$erros) {
        $stmt = $con->prepare("UPDATE servicos SET nome = ?, descricao = ?, preco = ?, ativo = ? WHERE id = ?");
        $stmt->bind_param("ssdii", $s['nome'], $s['descricao'], $s['preco'], $s['ativo'], $id);
        $stmt->execute();
        flash('sucesso', 'Serviço atualizado.');
        redirecionar('servicos.php');
    }
}

$pageTitle = 'Editar serviço';
include __DIR__ . '/includes/admin_header.php';
?>

<form method="post" class="form-admin">
    <?php echo csrf_campo(); ?>
    <?php if ($erros): ?>
        <div class="aviso-form erro"><ul><?php foreach ($erros as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
    <?php endif; ?>

    <label for="nome">Nome</label>
    <input type="text" name="nome" id="nome" maxlength="100" value="<?php echo e($s['nome']); ?>" required>

    <label for="descricao">Descrição</label>
    <textarea name="descricao" id="descricao" rows="5"><?php echo e($s['descricao']); ?></textarea>

    <label for="preco">Preço (€)</label>
    <input type="number" name="preco" id="preco" min="0" step="0.01" value="<?php echo e($s['preco']); ?>" required>

    <label for="ativo">Estado</label>
    <select name="ativo" id="ativo">
        <option value="1" <?php if ($s['ativo']) echo 'selected'; ?>>Ativo (visível no site)</option>
        <option value="0" <?php if (!$s['ativo']) echo 'selected'; ?>>Desativado</option>
    </select>

    <div class="botoes">
        <button type="submit" class="btn">Guardar alterações</button>
        <a href="servicos.php" class="btn btn-secundario">Cancelar</a>
    </div>
</form>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
