<?php
require_once __DIR__ . '/../includes/bootstrap.php';
exigir_admin();

// Guardar ordem, títulos e imagens do slideshow
if (e_post() && isset($_POST['ids'])) {
    csrf_verificar();
    $stmt = $con->prepare("UPDATE galeria SET titulo = ?, ordem = ?, mostrar_homepage = ?, titulo_homepage = ? WHERE id = ? AND servico_id IS NULL");
    foreach ((array) $_POST['ids'] as $i => $id) {
        $id = (int) $id;
        $ordem = $i + 1; // a ordem é a posição do cartão (arrastar e largar)
        $titulo = mb_substr(trim($_POST['titulo'][$i] ?? ''), 0, 100);
        $mostrar = in_array((string) $id, (array) ($_POST['mostrar'] ?? []), true) ? 1 : 0;
        $tituloHome = mb_substr(trim($_POST['titulo_homepage'][$i] ?? ''), 0, 150);
        $tituloHome = $tituloHome === '' ? null : $tituloHome;
        $stmt->bind_param("siisi", $titulo, $ordem, $mostrar, $tituloHome, $id);
        $stmt->execute();
    }
    flash('sucesso', 'Galeria e slideshow atualizados.');
    redirecionar('galeria.php');
}

$imagens = $con->query(
    "SELECT id, titulo, caminho_imagem, mostrar_homepage, ordem, titulo_homepage
     FROM galeria WHERE servico_id IS NULL ORDER BY ordem ASC, id ASC"
)->fetch_all(MYSQLI_ASSOC);

$imagensServicos = $con->query(
    "SELECT g.id, g.caminho_imagem, s.nome AS servico
     FROM galeria g JOIN servicos s ON g.servico_id = s.id ORDER BY s.nome, g.id"
)->fetch_all(MYSQLI_ASSOC);
$servicos = $con->query("SELECT id, nome FROM servicos WHERE ativo = 1 ORDER BY nome")->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Galeria';
$extraJs = ['js/galeria_admin.js'];
include __DIR__ . '/includes/admin_header.php';
?>

<div class="barra">
    <button type="button" class="btn btn-sucesso" data-abrir-modal="modal-upload">+ Adicionar imagem</button>
    <span class="dica direita">Arraste os cartões para mudar a ordem. As imagens marcadas aparecem no slideshow da página inicial.</span>
</div>

<?php if (!$imagens): ?>
    <div class="painel">A galeria ainda não tem imagens.</div>
<?php else: ?>
    <form method="post" id="form-galeria">
        <?php echo csrf_campo(); ?>
        <div class="galeria-admin" id="lista-galeria">
            <?php foreach ($imagens as $img): ?>
                <div class="slide-card<?php echo $img['mostrar_homepage'] ? ' selected' : ''; ?>" draggable="true">
                    <span class="pega" title="Arrastar">⠿ arrastar</span>
                    <img src="../<?php echo e($img['caminho_imagem']); ?>" alt="">
                    <input type="hidden" name="ids[]" value="<?php echo (int) $img['id']; ?>">
                    <label>Título
                        <input type="text" name="titulo[]" maxlength="100" value="<?php echo e($img['titulo']); ?>">
                    </label>
                    <label>
                        <input type="checkbox" class="chk-mostrar" name="mostrar[]" value="<?php echo (int) $img['id']; ?>" <?php if ($img['mostrar_homepage']) echo 'checked'; ?>>
                        Mostrar no slideshow
                    </label>
                    <label>Frase no slideshow
                        <input type="text" name="titulo_homepage[]" maxlength="150" value="<?php echo e($img['titulo_homepage']); ?>" placeholder="(usa o título)">
                    </label>
                    <div class="rodape-card">
                        <span class="dica">Posição <strong class="pos"><?php echo (int) $img['ordem']; ?></strong></span>
                        <button type="submit" form="eliminar-<?php echo (int) $img['id']; ?>" class="btn btn-perigo btn-pequeno" data-confirmar="Eliminar esta imagem?">Eliminar</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="botoes" style="margin-top:20px;">
            <button type="submit" class="btn">Guardar alterações</button>
        </div>
    </form>

    <?php // Formulários de eliminação ficam fora do formulário principal (HTML não permite forms dentro de forms) ?>
    <?php foreach ($imagens as $img): ?>
        <form method="post" action="eliminar_imagem.php" id="eliminar-<?php echo (int) $img['id']; ?>" hidden>
            <?php echo csrf_campo(); ?>
            <input type="hidden" name="id" value="<?php echo (int) $img['id']; ?>">
            <input type="hidden" name="voltar" value="galeria">
        </form>
    <?php endforeach; ?>
<?php endif; ?>

<section class="painel" style="margin-top:32px;">
    <h2>Imagens dos serviços</h2>
    <?php if (!$imagensServicos): ?>
        <p class="dica">Nenhum serviço tem imagens.</p>
    <?php else: ?>
        <div class="galeria-admin">
            <?php foreach ($imagensServicos as $img): ?>
                <div class="slide-card">
                    <img src="../<?php echo e($img['caminho_imagem']); ?>" alt="">
                    <div class="rodape-card">
                        <strong><?php echo e($img['servico']); ?></strong>
                        <form method="post" action="eliminar_imagem.php">
                            <?php echo csrf_campo(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $img['id']; ?>">
                            <input type="hidden" name="voltar" value="galeria">
                            <button type="submit" class="btn btn-perigo btn-pequeno" data-confirmar="Eliminar esta imagem?">Eliminar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="modal-bg" id="modal-upload">
    <form method="post" enctype="multipart/form-data" action="galeria_upload.php" class="form-admin">
        <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
        <h2 style="margin-top:0;">Adicionar imagem</h2>
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="voltar" value="galeria">
        <label for="titulo">Título</label>
        <input type="text" name="titulo" id="titulo" maxlength="100" required>
        <label for="servico_id">Destino</label>
        <select name="servico_id" id="servico_id">
            <option value="0">Galeria pública</option>
            <?php foreach ($servicos as $s): ?>
                <option value="<?php echo (int) $s['id']; ?>">Serviço: <?php echo e($s['nome']); ?></option>
            <?php endforeach; ?>
        </select>
        <label for="imagem">Imagem</label>
        <input type="file" name="imagem" id="imagem" accept="image/jpeg,image/png,image/webp" required>
        <p class="ajuda">JPG, PNG ou WEBP, até 8 MB.</p>
        <div class="botoes"><button type="submit" class="btn">Carregar</button></div>
    </form>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
