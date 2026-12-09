<?php
require_once __DIR__ . '/includes/bootstrap.php';

$erros = [];
$dados = ['nome' => '', 'email' => '', 'mensagem' => ''];

// Se o utilizador tiver sessão iniciada, preenche nome e email
if (esta_logado()) {
    $dados['nome'] = $_SESSION['user_nome'] ?? '';
    $dados['email'] = $_SESSION['user_email'] ?? '';
}

if (e_post()) {
    csrf_verificar();
    $dados['nome'] = trim($_POST['nome'] ?? '');
    $dados['email'] = trim($_POST['email'] ?? '');
    $dados['mensagem'] = trim($_POST['mensagem'] ?? '');

    if ($dados['nome'] === '') $erros[] = 'Indique o seu nome.';
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Indique um email válido.';
    if (mb_strlen($dados['mensagem']) < 10) $erros[] = 'A mensagem deve ter pelo menos 10 caracteres.';
    if (mb_strlen($dados['mensagem']) > 3000) $erros[] = 'A mensagem é demasiado longa (máx. 3000 caracteres).';

    // Campo escondido "anti-spam": pessoas não o preenchem, robôs sim
    if (!empty($_POST['website'])) $erros[] = 'Mensagem rejeitada.';

    if (!$erros) {
        // Guarda a mensagem na base de dados (o admin vê-as em admin/mensagens.php)
        $stmt = $con->prepare("INSERT INTO mensagens (nome, email, mensagem) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $dados['nome'], $dados['email'], $dados['mensagem']);
        $stmt->execute();

        flash('sucesso', 'Mensagem enviada com sucesso! Responderei em breve.');
        redirecionar('Contacto.php');
    }
}

$pageTitle = 'Contacto';
include __DIR__ . '/includes/header.php';
?>

    <main class="container contacto">
        <section class="contacto-coluna">
            <h1 class="cs__title">MANTENHA CONTACTO COMIGO</h1>
            <div class="cOTEkC"></div>

            <?php if ($erros): ?>
                <div class="aviso-form erro"><ul><?php foreach ($erros as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
            <?php endif; ?>

            <form class="contact-form" method="post" novalidate>
                <?php echo csrf_campo(); ?>
                <div class="contact-form-input">
                    <label for="input-nome" class="contact-label">Nome *</label>
                    <input id="input-nome" name="nome" placeholder="O seu nome" type="text" class="contact-input" maxlength="100" required value="<?php echo e($dados['nome']); ?>">
                </div>
                <div class="contact-form-input">
                    <label for="input-email" class="contact-label">E-mail *</label>
                    <input id="input-email" name="email" placeholder="O seu e-mail" type="email" class="contact-input" maxlength="255" required value="<?php echo e($dados['email']); ?>">
                </div>
                <div class="contact-form-input">
                    <label for="input-mensagem" class="contact-label">Mensagem *</label>
                    <textarea id="input-mensagem" name="mensagem" class="contact-input textarea" rows="5" maxlength="3000" required><?php echo e($dados['mensagem']); ?></textarea>
                </div>
                <div class="campo-escondido" aria-hidden="true">
                    <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                </div>
                <button class="boom-button" type="submit">Enviar mensagem</button>
            </form>
        </section>

        <section class="contacto-coluna contacto-info">
            <h2 class="cs__title">INFORMAÇÕES</h2>
            <div class="cOTEkC"></div>
            <p><strong>E-mail</strong><br><a href="mailto:josefina.geral@gmail.com">josefina.geral@gmail.com</a></p>
            <p><strong>Telefone</strong><br><a href="tel:+351967681245">+351 967 681 245</a></p>
            <p>
                <a href="https://api.whatsapp.com/send?phone=351967681245" target="_blank" rel="noopener" class="botao-whatsapp">
                    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="white" d="M20.5 3.49A11.82 11.82 0 0 0 12.05 0C5.46 0 .1 5.33.1 11.89c0 2.1.55 4.14 1.6 5.95L0 24l6.33-1.65a11.9 11.9 0 0 0 5.72 1.44h.01c6.58 0 11.94-5.33 11.95-11.89A11.8 11.8 0 0 0 20.5 3.49ZM12.05 21.79h-.01a9.9 9.9 0 0 1-5.05-1.38l-.36-.21-3.76.98 1-3.65-.23-.37a9.8 9.8 0 0 1-1.52-5.26c0-5.45 4.46-9.88 9.94-9.88 2.65 0 5.14 1.03 7.02 2.9a9.8 9.8 0 0 1 2.9 6.99c0 5.45-4.46 9.88-9.93 9.88Zm5.45-7.41c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.47-.89-.79-1.49-1.76-1.66-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.07c.15.2 2.1 3.2 5.1 4.49.71.3 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.77-.72 2.02-1.42.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
                    Enviar mensagem no WhatsApp
                </a>
            </p>
            <p><strong>Morada</strong><br>R. 4 de Julho 106,<br>2460-199 Alfeizerão</p>
        </section>
    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
