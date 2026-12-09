<?php
/*
 * Cabeçalho comum das páginas públicas.
 * Variáveis opcionais definidas antes do include:
 *   $pageTitle   - título da página
 *   $paginaAtual - nome do ficheiro, para marcar o link ativo no menu
 *   $extraCss    - array de ficheiros CSS adicionais
 *   $extraJs     - array de ficheiros JS adicionais
 *   $fundo       - imagem de fundo da página (null = sem imagem)
 *   $wrapperId   - id do div.wrapper (opcional)
 *   $headExtra   - HTML extra dentro do <head> (opcional)
 */
$pageTitle   = $pageTitle ?? SITE_NOME;
$paginaAtual = $paginaAtual ?? basename($_SERVER['PHP_SELF']);
$extraCss    = $extraCss ?? [];
$extraJs     = $extraJs ?? [];
$fundo       = array_key_exists('fundo', get_defined_vars()) ? $fundo : 'imagens/bg_login_page.jpg';
$wrapperId   = $wrapperId ?? '';
$headExtra   = $headExtra ?? '';

$menu = [
    'Homepage.php'     => 'Home',
    'galeria_ver.php'  => 'Galeria',
    'Reservar.php'     => 'Reservar',
    'Servicos_ver.php' => 'Serviços',
    'Sobre.php'        => 'Sobre',
    'Contacto.php'     => 'Contacto',
];
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Josefina Silva Photography — fotografia de casamentos, sessões em estúdio e eventos.">
    <title><?php echo e($pageTitle); ?> | <?php echo e(SITE_NOME); ?></title>
    <link rel="icon" type="image/png" href="imagens/favicon.png">
    <link rel="stylesheet" href="<?php echo e(asset('css/Global.css')); ?>">
    <?php foreach ($extraCss as $css): ?>
        <link rel="stylesheet" href="<?php echo e(asset($css)); ?>">
    <?php endforeach; ?>
    <script src="<?php echo e(asset('js/dropdown.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/modals.js')); ?>" defer></script>
    <?php foreach ($extraJs as $js): ?>
        <script src="<?php echo e(asset($js)); ?>" defer></script>
    <?php endforeach; ?>
    <?php echo $headExtra; ?>
</head>
<body>
<div class="wrapper"<?php if ($wrapperId) echo ' id="' . e($wrapperId) . '"'; ?><?php if ($fundo) echo ' style="background-image: url(\'' . e($fundo) . '\');"'; ?>>
    <header class="site-header">
        <a href="Homepage.php" class="logo-link">
            <img src="imagens/logo_josefinasilva_transparente_branco.png" alt="<?php echo e(SITE_NOME); ?>" class="logo">
        </a>

        <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Abrir menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav id="menu-principal">
            <ul>
                <?php foreach ($menu as $ficheiro => $nome): ?>
                    <li><a href="<?php echo $ficheiro; ?>"<?php if (strcasecmp($paginaAtual, $ficheiro) === 0) echo ' class="ativo" aria-current="page"'; ?>><?php echo $nome; ?></a></li>
                <?php endforeach; ?>
                <?php if (e_admin()): ?>
                    <li><a href="admin/dashboard.php" class="link-admin">🛠 Admin</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="dropdown">
            <button type="button" id="login-icon" class="login-button" aria-label="Conta" aria-haspopup="true">
                <img
                    id="login-img"
                    src="imagens/<?php echo esta_logado() ? 'user_icon_yesloggedin.png' : 'user_icon_notloggedin.png'; ?>"
                    alt=""
                    class="login"
                    data-loggedin="<?php echo esta_logado() ? '1' : '0'; ?>"
                >
            </button>
            <div id="dropdown-menu" class="dropdown-content">
                <?php if (esta_logado()): ?>
                    <span class="dropdown-nome">Olá, <?php echo e($_SESSION['user_nome']); ?></span>
                    <a href="pagina_utilizador.php">Minha Conta</a>
                    <a href="logout.php">Terminar sessão</a>
                <?php else: ?>
                    <a href="Login.php">Login</a>
                    <a href="Registar.php">Criar conta</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
