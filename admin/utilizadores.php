<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

// Ativar / desativar conta
if (e_post() && isset($_POST['alternar_id'])) {
    csrf_verificar();
    $id = (int) $_POST['alternar_id'];
    if ($id === (int) $_SESSION['user_id']) {
        flash('erro', 'Não pode desativar a sua própria conta.');
    } else {
        $stmt = $con->prepare("UPDATE contas_utilizador SET ativo = 1 - ativo WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('sucesso', 'Estado da conta atualizado.');
    }
    redirecionar('utilizadores.php?' . http_build_query(['q' => $_POST['q'] ?? '']));
}

// Pesquisa por nome, email ou telefone (consulta preparada → sem SQL injection)
$q = trim($_GET['q'] ?? '');
$sql = "SELECT id, nome, email, telefone, created_at, tipo, ativo FROM contas_utilizador";
if ($q !== '') {
    $sql .= " WHERE nome LIKE ? OR email LIKE ? OR telefone LIKE ?";
}
$stmt = $con->prepare($sql . " ORDER BY tipo = 'admin' DESC, nome");
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param("sss", $like, $like, $like);
}
$stmt->execute();
$utilizadores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Utilizadores';
include __DIR__ . '/includes/admin_header.php';
?>

<div class="barra">
    <form method="get">
        <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Pesquisar por nome, email ou telefone">
        <button type="submit" class="btn">Pesquisar</button>
        <?php if ($q !== ''): ?><a href="utilizadores.php" class="btn btn-secundario">Limpar</a><?php endif; ?>
    </form>
    <span class="direita"><?php echo count($utilizadores); ?> utilizador(es)</span>
</div>

<div class="tabela-wrap">
    <table class="tabela">
        <tr><th>Nome</th><th>Email</th><th>Telefone</th><th>Registo</th><th>Tipo</th><th>Estado</th><th>Ações</th></tr>
        <?php if (!$utilizadores): ?>
            <tr><td colspan="7" class="vazio">Nenhum utilizador encontrado.</td></tr>
        <?php endif; ?>
        <?php foreach ($utilizadores as $u): ?>
            <tr class="<?php echo $u['ativo'] ? '' : 'inativo'; ?>">
                <td><?php echo e($u['nome']); ?></td>
                <td><?php echo e($u['email']); ?></td>
                <td><?php echo e($u['telefone'] ?: '—'); ?></td>
                <td><?php echo e(date('d/m/Y', strtotime($u['created_at']))); ?></td>
                <td><span class="etiqueta <?php echo $u['tipo'] === 'admin' ? 'admin' : ''; ?>"><?php echo $u['tipo'] === 'admin' ? 'Admin' : 'Cliente'; ?></span></td>
                <td><span class="etiqueta <?php echo $u['ativo'] ? 'ativo' : 'inativo'; ?>"><?php echo $u['ativo'] ? 'Ativo' : 'Desativado'; ?></span></td>
                <td>
                    <div class="acoes">
                        <a href="editar_utilizador.php?id=<?php echo (int) $u['id']; ?>" class="btn btn-pequeno">Editar</a>
                        <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                            <form method="post">
                                <?php echo csrf_campo(); ?>
                                <input type="hidden" name="alternar_id" value="<?php echo (int) $u['id']; ?>">
                                <input type="hidden" name="q" value="<?php echo e($q); ?>">
                                <?php if ($u['ativo']): ?>
                                    <button type="submit" class="btn btn-perigo btn-pequeno" data-confirmar="Desativar a conta de <?php echo e($u['nome']); ?>?">Desativar</button>
                                <?php else: ?>
                                    <button type="submit" class="btn btn-sucesso btn-pequeno">Ativar</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
