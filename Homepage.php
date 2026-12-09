<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Imagens escolhidas pelo administrador para o slideshow (admin/galeria.php)
$slideshow = [];
$res = $con->query(
    "SELECT COALESCE(NULLIF(titulo_homepage, ''), titulo) AS titulo, caminho_imagem
     FROM galeria
     WHERE mostrar_homepage = 1
     ORDER BY ordem ASC, id ASC"
);
while ($img = $res->fetch_assoc()) {
    $slideshow[] = $img;
}

$pageTitle = 'Início';
$fundo = $slideshow[0]['caminho_imagem'] ?? 'imagens/bg_login_page.jpg';
$wrapperId = 'slideshow-home';
$extraCss = ['css/homepage.css'];
$extraJs = ['js/slideshow.js'];
$headExtra = '<script>window.slides = ' . json_encode($slideshow, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) . ';</script>';
include __DIR__ . '/includes/header.php';
?>

    <main id="slideshow-area" class="slideshow-area">
        <div id="slide-fade" class="slide-fade"></div>

        <?php if (count($slideshow) > 1): ?>
            <button type="button" id="slide-prev" class="slide-seta slide-seta-esq" aria-label="Imagem anterior">&#8249;</button>
            <button type="button" id="slide-next" class="slide-seta slide-seta-dir" aria-label="Imagem seguinte">&#8250;</button>
        <?php endif; ?>

        <div class="slide-centro">
            <h1 id="slide-title" class="slide-titulo">
                <?php echo e($slideshow[0]['titulo'] ?? 'Josefina Silva Photography'); ?>
            </h1>
            <a href="Reservar.php" class="btn slide-cta">Reservar sessão</a>
        </div>

        <?php if (count($slideshow) > 1): ?>
            <div id="slideshow-menu" class="slide-pontos">
                <?php foreach ($slideshow as $idx => $img): ?>
                    <button type="button" class="slide-dot<?php echo $idx === 0 ? ' ativo' : ''; ?>" data-idx="<?php echo $idx; ?>" aria-label="Imagem <?php echo $idx + 1; ?>"></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
