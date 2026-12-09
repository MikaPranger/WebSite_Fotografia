<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

if (e_post()) {
    csrf_verificar();
    $id = (int) ($_POST['id'] ?? 0);
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'lida' || $acao === 'nao_lida') {
        $lida = $acao === 'lida' ? 1 : 0;
        $stmt = $con->prepare("UPDATE mensagens SET lida = ? WHERE id = ?");
        $stmt->bind_param("ii", $lida, $id);
        $stmt->execute();
    } elseif ($acao === 'eliminar') {
        $stmt = $con->prepare("DELETE FROM mensagens WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        flash('sucesso', 'Mensagem eliminada.');
    }
    redirecionar('mensagens.php');
}

$mensagens = $con->query("SELECT id, nome, email, mensagem, lida, criado_em FROM mensagens ORDER BY lida ASC, criado_em DESC")
                 ->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Mensagens';
include __DIR__ . '/includes/admin_header.php';
?>

<?php if (!$mensagens): ?>
    <div class="painel">Ainda não chegaram mensagens pelo formulário de contacto.</div>
<?php endif; ?>

<?php foreach ($mensagens as $m): ?>
    <article class="mensagem<?php echo $m['lida'] ? '' : ' nao-lida'; ?>">
        <div class="cabecalho">
            <strong><?php echo e($m['nome']); ?></strong>
            <a href="mailto:<?php echo e($m['email']); ?>?subject=<?php echo rawurlencode('Re: contacto pelo site'); ?>"><?php echo e($m['email']); ?></a>
            <?php if (!$m['lida']): ?><span class="etiqueta pendente">Nova</span><?php endif; ?>
            <span class="data"><?php echo e(date('d/m/Y H:i', strtotime($m['criado_em']))); ?></span>
        </div>
        <p class="texto"><?php echo e($m['mensagem']); ?></p>
        <div class="acoes">
            <a class="btn btn-pequeno" href="mailto:<?php echo e($m['email']); ?>?subject=<?php echo rawurlencode('Re: contacto pelo site'); ?>">Responder por email</a>
            <form method="post">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>">
                <input type="hidden" name="acao" value="<?php echo $m['lida'] ? 'nao_lida' : 'lida'; ?>">
                <button type="submit" class="btn btn-secundario btn-pequeno"><?php echo $m['lida'] ? 'Marcar como não lida' : 'Marcar como lida'; ?></button>
            </form>
            <form method="post">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>">
                <input type="hidden" name="acao" value="eliminar">
                <button type="submit" class="btn btn-perigo btn-pequeno" data-confirmar="Eliminar esta mensagem?">Eliminar</button>
            </form>
        </div>
    </article>
<?php endforeach; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
