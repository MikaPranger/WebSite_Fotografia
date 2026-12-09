<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

if (e_post()) {
    csrf_verificar();

    // Ativar / desativar
    if (isset($_POST['alternar_id'])) {
        $id = (int) $_POST['alternar_id'];
        $stmt = $con->prepare("UPDATE servicos SET ativo = 1 - ativo WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('sucesso', 'Estado do serviço atualizado.');
    }

    // Novo serviço
    if (isset($_POST['novo'])) {
        $nome = trim($_POST['nome'] ?? '');
        $preco = str_replace(',', '.', trim($_POST['preco'] ?? ''));
        $descricao = trim($_POST['descricao'] ?? '');
        if ($nome === '' || !is_numeric($preco) || $preco < 0) {
            flash('erro', 'Indique um nome e um preço válido.');
        } else {
            $stmt = $con->prepare("INSERT INTO servicos (nome, preco, descricao) VALUES (?, ?, ?)");
            $stmt->bind_param("sds", $nome, $preco, $descricao);
            $stmt->execute();
            flash('sucesso', 'Serviço adicionado.');
        }
    }
    redirecionar('servicos.php');
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT s.id, s.nome, s.descricao, s.preco, s.ativo,
               (SELECT COUNT(*) FROM reservas r WHERE r.id_servico = s.id AND r.ativo = 1) AS num_reservas,
               (SELECT COUNT(*) FROM galeria g WHERE g.servico_id = s.id) AS num_imagens
        FROM servicos s";
if ($q !== '') $sql .= " WHERE s.nome LIKE ? OR s.descricao LIKE ?";
$stmt = $con->prepare($sql . " ORDER BY s.ativo DESC, s.nome");
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt->bind_param("ss", $like, $like);
}
$stmt->execute();
$servicos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Serviços';
include __DIR__ . '/includes/admin_header.php';
?>

<div class="barra">
    <form method="get">
        <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="Pesquisar por nome ou descrição">
        <button type="submit" class="btn">Pesquisar</button>
        <?php if ($q !== ''): ?><a href="servicos.php" class="btn btn-secundario">Limpar</a><?php endif; ?>
    </form>
    <button type="button" class="btn btn-sucesso direita" data-abrir-modal="modal-novo">+ Novo serviço</button>
</div>

<div class="tabela-wrap">
    <table class="tabela">
        <tr><th>Nome</th><th>Descrição</th><th>Preço</th><th>Reservas</th><th>Imagens</th><th>Estado</th><th>Ações</th></tr>
        <?php if (!$servicos): ?>
            <tr><td colspan="7" class="vazio">Nenhum serviço encontrado.</td></tr>
        <?php endif; ?>
        <?php foreach ($servicos as $s): ?>
            <tr class="<?php echo $s['ativo'] ? '' : 'inativo'; ?>">
                <td><strong><?php echo e($s['nome']); ?></strong></td>
                <td><?php echo e(mb_strimwidth((string) $s['descricao'], 0, 80, '…')); ?></td>
                <td><?php echo e(number_format((float) $s['preco'], 2, ',', ' ')); ?> €</td>
                <td><?php echo (int) $s['num_reservas']; ?></td>
                <td><?php echo (int) $s['num_imagens']; ?></td>
                <td><span class="etiqueta <?php echo $s['ativo'] ? 'ativo' : 'inativo'; ?>"><?php echo $s['ativo'] ? 'Ativo' : 'Desativado'; ?></span></td>
                <td>
                    <div class="acoes">
                        <a href="editar_servico.php?id=<?php echo (int) $s['id']; ?>" class="btn btn-pequeno">Editar</a>
                        <form method="post">
                            <?php echo csrf_campo(); ?>
                            <input type="hidden" name="alternar_id" value="<?php echo (int) $s['id']; ?>">
                            <?php if ($s['ativo']): ?>
                                <button type="submit" class="btn btn-perigo btn-pequeno" data-confirmar="Desativar o serviço <?php echo e($s['nome']); ?>? Deixa de aparecer no site.">Desativar</button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-sucesso btn-pequeno">Ativar</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="modal-bg" id="modal-novo">
    <form method="post" class="form-admin">
        <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
        <h2 style="margin-top:0;">Novo serviço</h2>
        <?php echo csrf_campo(); ?>
        <label for="nome">Nome</label>
        <input type="text" name="nome" id="nome" maxlength="100" required>
        <label for="preco">Preço (€)</label>
        <input type="number" name="preco" id="preco" min="0" step="0.01" required>
        <label for="descricao">Descrição</label>
        <textarea name="descricao" id="descricao" rows="4"></textarea>
        <div class="botoes"><button type="submit" name="novo" value="1" class="btn">Adicionar</button></div>
    </form>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
