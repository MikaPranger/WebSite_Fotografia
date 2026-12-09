<?php
require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Sobre';
include __DIR__ . '/includes/header.php';
?>

    <main class="sobre-container">
        <img src="imagens/imagem_sobre.jpg" alt="Alianças de casamento fotografadas por Josefina Silva" class="sobre-img">
        <div class="sobre-content">
            <h1 class="sobre-titulo">Olá, sou a Josefina</h1>
            <div class="sobre-text">
                <p>Muito prazer! Sou a Josefina Silva, fotógrafa, casada e mãe de duas meninas.
                Gosto de contar histórias e de eternizar momentos através do olhar — é algo que me move.</p>
                <p>O meu objetivo é preservar as suas melhores memórias, para que, sempre que sentirem vontade,
                possam ser relembradas com detalhe, revivendo toda a felicidade e emoção daquele capítulo tão especial das vossas vidas.</p>

                <a href="Reservar.php" class="btn">Marcar uma sessão</a>

                <div class="sobre-social">
                    <a href="https://www.instagram.com/josefinaphotography/" target="_blank" rel="noopener" title="Instagram"><img src="imagens/Instagram_icon.png" alt="Instagram"></a>
                    <a href="https://www.facebook.com/Josefinasilvaphotography" target="_blank" rel="noopener" title="Facebook"><img src="imagens/Facebook_icon.png" alt="Facebook"></a>
                    <a href="https://pt.pinterest.com/josefinageral/_created/" target="_blank" rel="noopener" title="Pinterest"><img src="imagens/Pinterest_icon.png" alt="Pinterest"></a>
                    <a href="https://x.com/GeralJosefina" target="_blank" rel="noopener" title="X"><img src="imagens/X_icon.png" alt="X"></a>
                </div>
            </div>
        </div>
    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
