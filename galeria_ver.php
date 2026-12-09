<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Imagens da galeria (as que não pertencem a um serviço)
$imagens = $con->query(
    "SELECT id, titulo, caminho_imagem FROM galeria
     WHERE servico_id IS NULL
     ORDER BY ordem ASC, data_upload DESC, id DESC"
)->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Galeria';
$extraCss = ['css/galeria.css'];
$extraJs = ['js/galeria.js'];
include __DIR__ . '/includes/header.php';
?>

    <main class="caixa-conteudo">
        <h1>Galeria</h1>
        <div class="titulo-divisor"></div>

        <?php if (e_admin()): ?>
            <button type="button" class="btn" data-abrir-modal="modal-upload-galeria">+ Adicionar imagem</button>
        <?php endif; ?>

        <?php if (!$imagens): ?>
            <p class="galeria-vazia">Ainda não há imagens na galeria.</p>
        <?php else: ?>
            <div class="galeria-grelha">
                <?php foreach ($imagens as $i => $img): ?>
                    <figure class="galeria-item">
                        <button type="button" class="galeria-abrir" data-idx="<?php echo $i; ?>" aria-label="Ver <?php echo e($img['titulo']); ?> em tamanho grande">
                            <img src="<?php echo e($img['caminho_imagem']); ?>" alt="<?php echo e($img['titulo']); ?>" loading="lazy">
                        </button>
                        <?php if ($img['titulo']): ?>
                            <figcaption><?php echo e($img['titulo']); ?></figcaption>
                        <?php endif; ?>
                        <?php if (e_admin()): ?>
                            <form method="post" action="admin/eliminar_imagem.php" onsubmit="return confirm('Eliminar esta imagem?');">
                                <?php echo csrf_campo(); ?>
                                <input type="hidden" name="id" value="<?php echo (int) $img['id']; ?>">
                                <input type="hidden" name="voltar" value="galeria_ver">
                                <button type="submit" class="btn btn-perigo btn-pequeno">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Visualizador de imagens (lightbox) -->
    <div class="lightbox" id="lightbox" hidden>
        <button type="button" class="lightbox-fechar" aria-label="Fechar">&times;</button>
        <button type="button" class="lightbox-seta lightbox-ant" aria-label="Anterior">&#8249;</button>
        <figure>
            <img id="lightbox-img" src="" alt="">
            <figcaption id="lightbox-legenda"></figcaption>
        </figure>
        <button type="button" class="lightbox-seta lightbox-seg" aria-label="Seguinte">&#8250;</button>
    </div>
    <script>
        window.galeriaImagens = <?php echo json_encode(array_map(fn($i) => ['src' => $i['caminho_imagem'], 'titulo' => $i['titulo']], $imagens), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE); ?>;
    </script>

    <?php if (e_admin()): ?>
        <div class="modal-bg" id="modal-upload-galeria">
            <div class="modal-caixa">
                <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
                <h3>Adicionar imagem à galeria</h3>
                <form method="post" enctype="multipart/form-data" action="admin/galeria_upload.php">
                    <?php echo csrf_campo(); ?>
                    <input type="hidden" name="voltar" value="galeria_ver">
                    <label for="titulo">Título</label>
                    <input type="text" name="titulo" id="titulo" maxlength="100" required>
                    <label for="imagem">Imagem (JPG, PNG ou WEBP, máx. 8 MB)</label>
                    <input type="file" name="imagem" id="imagem" accept="image/jpeg,image/png,image/webp" required>
                    <button type="submit" class="btn" style="margin-top:16px;width:100%;">Carregar imagem</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
