<?php
/*
 * Rodapé comum das páginas públicas + alertas (mensagens flash).
 */
$redes = [
    ['https://www.instagram.com/josefinaphotography/', 'imagens/Instagram_icon.png', 'Instagram'],
    ['https://www.facebook.com/Josefinasilvaphotography', 'imagens/Facebook_icon.png', 'Facebook'],
    ['https://pt.pinterest.com/josefinageral/_created/', 'imagens/Pinterest_icon.png', 'Pinterest'],
    ['https://x.com/GeralJosefina', 'imagens/X_icon.png', 'X'],
];
$flash = obter_flash();
?>
    <footer class="Rodape">
        <div class="rodape-row">
            <div class="rodape-logo-nav">
                <div class="rodape-logo">
                    <a href="Homepage.php">
                        <img src="imagens/logo_josefinasilva_transparente_branco.png" alt="<?php echo e(SITE_NOME); ?>" class="logoRodape">
                    </a>
                </div>
                <div class="rodape-nav-col">
                    <div class="navrodape navrodape-row1">
                        <a href="Homepage.php">Home</a>
                        <span>|</span>
                        <a href="galeria_ver.php">Galeria</a>
                        <span>|</span>
                        <a href="Reservar.php">Reservar</a>
                    </div>
                    <div class="navrodape navrodape-row2">
                        <a href="Servicos_ver.php">Serviços</a>
                        <span>|</span>
                        <a href="Sobre.php">Sobre</a>
                        <span>|</span>
                        <a href="Contacto.php">Contacto</a>
                        <?php if (e_admin()): ?>
                            <span>|</span>
                            <a href="admin/dashboard.php" class="admin-link">🛠 Admin</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="Conecte_se">
                <div class="social-label">FIQUE CONECTADO</div>
                <div class="social-label">SIGA-ME NAS REDES</div>
                <div class="social-icons">
                    <?php foreach ($redes as [$url, $icone, $nome]): ?>
                        <a href="<?php echo e($url); ?>" target="_blank" rel="noopener" title="<?php echo e($nome); ?>">
                            <img src="<?php echo e($icone); ?>" alt="<?php echo e($nome); ?>">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="rodape-separador"></div>
        <div class="rodape-direitos">
            <p>&copy; <?php echo date('Y'); ?> <?php echo e(SITE_NOME); ?>. Todos os direitos reservados.</p>
        </div>
    </footer>
</div><!-- /.wrapper -->

<?php if ($flash): ?>
    <div class="alerta alerta-<?php echo $flash['tipo'] === 'erro' ? 'erro' : 'sucesso'; ?>" role="status">
        <?php echo e($flash['mensagem']); ?>
    </div>
<?php endif; ?>
<?php if (!empty($extraFooterHtml)) echo $extraFooterHtml; ?>
</body>
</html>
