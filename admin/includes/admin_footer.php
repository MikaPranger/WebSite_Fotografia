<?php $flash = obter_flash(); ?>
        </main>
    </div>
</div>
<?php if ($flash): ?>
    <div class="alerta alerta-<?php echo $flash['tipo'] === 'erro' ? 'erro' : 'sucesso'; ?>" role="status"><?php echo e($flash['mensagem']); ?></div>
<?php endif; ?>
</body>
</html>
