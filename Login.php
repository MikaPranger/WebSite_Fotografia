<?php
require_once __DIR__ . '/includes/bootstrap.php';

$erro = '';
$email = '';

if (e_post() && !esta_logado()) {
    csrf_verificar();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $con->prepare("SELECT id, nome, email, password, tipo, ativo FROM contas_utilizador WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Mensagem genérica: não revela se o email existe ou não
    if (!$user || !password_verify($password, $user['password'])) {
        $erro = 'Email ou palavra-passe incorretos.';
    } elseif ((int) $user['ativo'] === 0) {
        $erro = 'A sua conta está desativada. Contacte o administrador.';
    } else {
        session_regenerate_id(true); // evita "session fixation"
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_nome'] = $user['nome'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_tipo'] = $user['tipo'];

        flash('sucesso', 'Bem-vindo(a), ' . $user['nome'] . '!');
        $destino = $_SESSION['depois_login'] ?? 'Homepage.php';
        unset($_SESSION['depois_login']);
        redirecionar($destino);
    }
}

$pageTitle = 'Login';
$extraCss = ['css/Loginpages.css'];
include __DIR__ . '/includes/header.php';
?>

    <main class="page-bg">
        <div class="center-content login-content">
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
                            <h3>Login</h3>
                            <?php if ($erro): ?>
                                <div class="aviso-form erro"><?php echo e($erro); ?></div>
                            <?php endif; ?>
                            <div class="form-wrapper">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required autocomplete="email" value="<?php echo e($email); ?>">
                            </div>
                            <div class="form-wrapper">
                                <label for="password">Palavra-passe</label>
                                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                            </div>
                            <div class="form-wrapper">
                                <a href="Registar.php" class="register-link">Não tem conta? Registe-se</a>
                            </div>
                            <div class="form-wrapper">
                                <a href="Contacto.php" class="forgot-password">Esqueceu-se da palavra-passe? Contacte-nos</a>
                            </div>
                            <button type="submit">Entrar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
