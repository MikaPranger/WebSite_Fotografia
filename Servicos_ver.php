<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Adicionar serviço (apenas admin)
if (e_admin() && e_post() && isset($_POST['novo_servico'])) {
    csrf_verificar();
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
    redirecionar('Servicos_ver.php');
}

// Serviços ativos + respetivas imagens (uma só consulta para as imagens)
$servicos = $con->query("SELECT id, nome, preco, descricao FROM servicos WHERE ativo = 1 ORDER BY nome")
                ->fetch_all(MYSQLI_ASSOC);

$imagensPorServico = [];
$res = $con->query("SELECT id, servico_id, caminho_imagem, titulo FROM galeria WHERE servico_id IS NOT NULL ORDER BY id");
while ($img = $res->fetch_assoc()) {
    $imagensPorServico[$img['servico_id']][] = $img;
}

function preco_formatado($preco)
{
    return (float) $preco > 0 ? 'desde ' . number_format((float) $preco, 2, ',', ' ') . ' €' : 'Sob consulta';
}

$pageTitle = 'Serviços';
$extraCss = ['css/servicos.css'];
include __DIR__ . '/includes/header.php';
?>

    <main class="caixa-conteudo">
        <h1>Serviços</h1>
        <div class="titulo-divisor"></div>

        <?php if (e_admin()): ?>
            <div class="admin-barra">
                <button type="button" class="btn" data-abrir-modal="modal-novo-servico">+ Adicionar serviço</button>
                <button type="button" class="btn btn-secundario" data-abrir-modal="modal-imagem-servico">+ Adicionar imagem a um serviço</button>
            </div>
        <?php endif; ?>

        <?php if (!$servicos): ?>
            <p>De momento não há serviços disponíveis.</p>
        <?php endif; ?>

        <div class="servicos-grelha">
            <?php foreach ($servicos as $s): $imgs = $imagensPorServico[$s['id']] ?? []; ?>
                <article class="servico-cartao">
                    <button type="button" class="servico-capa" data-abrir-modal="servico-<?php echo (int) $s['id']; ?>" aria-label="Ver detalhes de <?php echo e($s['nome']); ?>">
                        <?php if ($imgs): ?>
                            <img src="<?php echo e($imgs[0]['caminho_imagem']); ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="servico-sem-img">📷</span>
                        <?php endif; ?>
                    </button>
                    <div class="servico-info">
                        <h2><?php echo e($s['nome']); ?></h2>
                        <p class="servico-preco"><?php echo preco_formatado($s['preco']); ?></p>
                        <p class="servico-desc"><?php echo e(mb_strimwidth((string) $s['descricao'], 0, 140, '…')); ?></p>
                        <div class="servico-acoes">
                            <button type="button" class="btn btn-secundario btn-pequeno" data-abrir-modal="servico-<?php echo (int) $s['id']; ?>">Ver detalhes</button>
                            <a href="Reservar.php?servico=<?php echo (int) $s['id']; ?>" class="btn btn-pequeno">Reservar</a>
                        </div>
                    </div>
                </article>

                <!-- Detalhes do serviço -->
                <div class="modal-bg" id="servico-<?php echo (int) $s['id']; ?>">
                    <div class="modal-caixa servico-modal">
                        <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
                        <h2><?php echo e($s['nome']); ?></h2>
                        <p class="servico-preco"><?php echo preco_formatado($s['preco']); ?></p>
                        <?php if ($imgs): ?>
                            <div class="modal-imagens">
                                <?php foreach ($imgs as $img): ?>
                                    <div class="modal-img-wrapper">
                                        <a href="<?php echo e($img['caminho_imagem']); ?>" target="_blank" rel="noopener">
                                            <img src="<?php echo e($img['caminho_imagem']); ?>" alt="<?php echo e($img['titulo'] ?: $s['nome']); ?>" loading="lazy">
                                        </a>
                                        <?php if (e_admin()): ?>
                                            <form method="post" action="admin/eliminar_imagem.php" onsubmit="return confirm('Eliminar esta imagem?');">
                                                <?php echo csrf_campo(); ?>
                                                <input type="hidden" name="id" value="<?php echo (int) $img['id']; ?>">
                                                <input type="hidden" name="voltar" value="servicos_ver">
                                                <button type="submit" class="btn-eliminar-imagem" title="Eliminar imagem">&times;</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <p class="servico-desc-completa"><?php echo nl2br(e($s['descricao'])); ?></p>
                        <a href="Reservar.php?servico=<?php echo (int) $s['id']; ?>" class="btn">Reservar este serviço</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php if (e_admin()): ?>
        <div class="modal-bg" id="modal-novo-servico">
            <div class="modal-caixa">
                <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
                <h3>Novo serviço</h3>
                <form method="post">
                    <?php echo csrf_campo(); ?>
                    <label for="nome">Nome do serviço</label>
                    <input type="text" name="nome" id="nome" maxlength="100" required>
                    <label for="preco">Preço (€)</label>
                    <input type="number" name="preco" id="preco" min="0" step="0.01" required>
                    <label for="descricao">Descrição</label>
                    <textarea name="descricao" id="descricao" rows="4" required></textarea>
                    <button type="submit" name="novo_servico" value="1" class="btn" style="margin-top:16px;width:100%;">Adicionar</button>
                </form>
            </div>
        </div>

        <div class="modal-bg" id="modal-imagem-servico">
            <div class="modal-caixa">
                <button type="button" class="modal-fechar" aria-label="Fechar">&times;</button>
                <h3>Adicionar imagem a um serviço</h3>
                <form method="post" enctype="multipart/form-data" action="admin/galeria_upload.php">
                    <?php echo csrf_campo(); ?>
                    <input type="hidden" name="voltar" value="servicos_ver">
                    <label for="servico_id">Serviço</label>
                    <select name="servico_id" id="servico_id" required>
                        <option value="">Escolha o serviço</option>
                        <?php foreach ($servicos as $s): ?>
                            <option value="<?php echo (int) $s['id']; ?>"><?php echo e($s['nome']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="imagem">Imagem (JPG, PNG ou WEBP, máx. 8 MB)</label>
                    <input type="file" name="imagem" id="imagem" accept="image/jpeg,image/png,image/webp" required>
                    <button type="submit" class="btn" style="margin-top:16px;width:100%;">Carregar imagem</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
