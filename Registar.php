<?php
require_once __DIR__ . '/includes/bootstrap.php';

$erros = [];
$dados = ['nome' => '', 'email' => '', 'telefone' => ''];

if (e_post() && !esta_logado()) {
    csrf_verificar();
    $dados['nome'] = trim($_POST['nome'] ?? '');
    $dados['email'] = trim($_POST['email'] ?? '');
    $dados['telefone'] = preg_replace('/\s+/', '', $_POST['telefone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmar = $_POST['confirm_password'] ?? '';

    if ($dados['nome'] === '' || mb_strlen($dados['nome']) > 100) $erros[] = 'Indique o seu nome.';
    if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'Indique um email válido.';
    if (!telefone_valido($dados['telefone'])) $erros[] = 'O telefone deve ter 9 dígitos.';
    if (strlen($password) < 8) $erros[] = 'A palavra-passe deve ter pelo menos 8 caracteres.';
    if ($password !== $confirmar) $erros[] = 'As palavras-passe não coincidem.';

    if (!$erros) {
        $stmt = $con->prepare("SELECT id FROM contas_utilizador WHERE email = ?");
        $stmt->bind_param("s", $dados['email']);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erros[] = 'Este email já está registado.';
        }
    }

    if (!$erros) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $con->prepare("INSERT INTO contas_utilizador (nome, email, telefone, password) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $dados['nome'], $dados['email'], $dados['telefone'], $hash);
        $stmt->execute();

        flash('sucesso', 'Conta criada com sucesso! Já pode fazer login.');
        redirecionar('Login.php');
    }
}

$pageTitle = 'Criar conta';
$extraCss = ['css/Loginpages.css'];
include __DIR__ . '/includes/header.php';
?>

    <main class="page-bg">
        <div class="center-content registar-content">
            <div class="login-page">
                <div class="inner">
                    <?php if (esta_logado()): ?>
                        <div class="caixa-ja-logado">
                            <h3>Já tem sessão iniciada</h3>
                            <p><a href="pagina_utilizador.php" class="btn">Ir para a minha conta</a></p>
                        </div>
                    <?php else: ?>
                        <form method="post" novalidate>
                            <?php echo csrf_campo(); ?>
                            <h3>Criar conta</h3>
                            <?php if ($erros): ?>
                                <div class="aviso-form erro"><ul><?php foreach ($erros as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
                            <?php endif; ?>
                            <div class="form-wrapper">
                                <label for="nome">Nome</label>
                                <input type="text" class="form-control" id="nome" name="nome" required maxlength="100" autocomplete="name" value="<?php echo e($dados['nome']); ?>">
                            </div>
                            <div class="form-wrapper">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required autocomplete="email" value="<?php echo e($dados['email']); ?>">
                            </div>
                            <div class="form-wrapper">
                                <label for="telefone">Telefone</label>
                                <input type="tel" class="form-control" id="telefone" name="telefone" required pattern="\d{9}" inputmode="numeric" maxlength="9" title="Insira um número com 9 dígitos" autocomplete="tel" value="<?php echo e($dados['telefone']); ?>">
                            </div>
                            <div class="form-group">
                                <div class="form-wrapper">
                                    <label for="password">Palavra-passe</label>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                                </div>
                                <div class="form-wrapper">
                                    <label for="confirm_password">Confirmar</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                                </div>
                            </div>
                            <div class="form-wrapper">
                                <a href="Login.php" class="register-link">Já tem conta? Faça login</a>
                            </div>
                            <button type="submit">Registar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
